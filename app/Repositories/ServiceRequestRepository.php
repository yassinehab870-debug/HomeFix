<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Domain\OfferStatus;
use App\Domain\RequestStatus;
use App\Models\RequestAttachment;
use App\Models\ServiceRequest;

final class ServiceRequestRepository extends Repository implements ServiceRequestRepositoryInterface
{
    /** Columns the customer may change while the request is pending (FR-2.1). */
    public const EDITABLE = ['category_id', 'title', 'description', 'urgency', 'preferred_time', 'budget_egp', 'district', 'location_details'];

    private const SELECT = "
        SELECT r.*, c.name AS category_name, cu.full_name AS customer_name,
               t.full_name AS technician_name, t.phone AS technician_phone, tc.name AS technician_specialty,
               (SELECT COUNT(*) FROM offers o WHERE o.request_id = r.id AND o.status = 'pending') AS pending_offers,
               (SELECT COUNT(*) FROM request_attachments a WHERE a.request_id = r.id) AS attachment_count,
               rv.id AS review_id
        FROM service_requests r
        JOIN categories c ON c.id = r.category_id
        JOIN users cu ON cu.id = r.customer_id
        LEFT JOIN users t ON t.id = r.assigned_technician_id
        LEFT JOIN technician_profiles tp ON tp.user_id = t.id
        LEFT JOIN categories tc ON tc.id = tp.category_id
        LEFT JOIN reviews rv ON rv.request_id = r.id";

    public function findById(int $id): ?ServiceRequest
    {
        $row = $this->fetchOne(self::SELECT . ' WHERE r.id = ?', [$id]);
        if ($row === null) {
            return null;
        }
        $request = ServiceRequest::fromRow($row);
        $request->setAttachments($this->attachments($id));
        return $request;
    }

    public function forCustomer(int $customerId): array
    {
        $rows = $this->fetchAll(self::SELECT . ' WHERE r.customer_id = ? ORDER BY r.created_at DESC, r.id DESC', [$customerId]);
        return array_map([ServiceRequest::class, 'fromRow'], $rows);
    }

    public function create(ServiceRequest $request): ServiceRequest
    {
        $data = $request->toArray();
        $this->execute(
            'INSERT INTO service_requests
                (customer_id, category_id, title, description, urgency, preferred_time, budget_egp, district, location_details, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['customer_id'], $data['category_id'], $data['title'], $data['description'], $data['urgency'],
                $data['preferred_time'], $data['budget_egp'], $data['district'], $data['location_details'], RequestStatus::PENDING,
            ]
        );
        return $this->findById((int) $this->pdo()->lastInsertId()) ?? $request;
    }

    public function updateDetails(int $id, array $fields): bool
    {
        $fields = array_intersect_key($fields, array_flip(self::EDITABLE));
        if ($fields === []) {
            return false;
        }
        $set = implode(', ', array_map(static fn (string $column): string => "{$column} = ?", array_keys($fields)));
        $statement = $this->pdo()->prepare("UPDATE service_requests SET {$set} WHERE id = ? AND status = ?");
        $statement->execute([...array_values($fields), $id, RequestStatus::PENDING]);
        // rowCount is 0 when nothing changed, so confirm the request is still pending.
        return $statement->rowCount() > 0
            || (string) $this->scalar('SELECT status FROM service_requests WHERE id = ?', [$id]) === RequestStatus::PENDING;
    }

    public function cancel(int $id, int $cancelledBy, ?string $reason, ?array $fromStatuses = null): bool
    {
        $from = array_values($fromStatuses ?? [RequestStatus::PENDING, RequestStatus::ACCEPTED]);
        if ($from === []) {
            return false;
        }

        return (bool) $this->db->transaction(function () use ($id, $cancelledBy, $reason, $from): bool {
            $updated = $this->execute(
                'UPDATE service_requests SET status = ?, cancelled_by = ?, cancel_reason = ?
                 WHERE id = ? AND status IN (' . implode(', ', array_fill(0, count($from), '?')) . ')',
                [RequestStatus::CANCELLED, $cancelledBy, $reason, $id, ...$from]
            );
            if ($updated === 0) {
                return false;
            }
            $this->execute(
                'UPDATE offers SET status = ? WHERE request_id = ? AND status = ?',
                [OfferStatus::REJECTED, $id, OfferStatus::PENDING]
            );
            return true;
        });
    }

    public function allForAdmin(?string $status = null, int $limit = 200): array
    {
        $sql = "SELECT r.*, c.name AS category_name, cu.full_name AS customer_name, cu.phone AS customer_phone,
                       t.full_name AS technician_name,
                       (SELECT COUNT(*) FROM offers o WHERE o.request_id = r.id AND o.status IN ('pending', 'accepted')) AS total_offers
                FROM service_requests r
                JOIN categories c ON c.id = r.category_id
                JOIN users cu ON cu.id = r.customer_id
                LEFT JOIN users t ON t.id = r.assigned_technician_id";
        $params = [];
        if ($status !== null && in_array($status, RequestStatus::ALL, true)) {
            $sql .= ' WHERE r.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY r.created_at DESC, r.id DESC LIMIT ' . max(1, min($limit, 500));

        return array_map([ServiceRequest::class, 'fromRow'], $this->fetchAll($sql, $params));
    }

    public function openForTechnician(int $categoryId, int $technicianId, ?string $area = null): array
    {
        $sql = "SELECT r.id, r.customer_id, r.category_id, r.title, r.description, r.urgency, r.status, r.preferred_time,
                       r.budget_egp, r.district, r.created_at, c.name AS category_name,
                       (SELECT COUNT(*) FROM offers o WHERE o.request_id = r.id AND o.status IN ('pending', 'accepted')) AS total_offers,
                       (SELECT COUNT(*) FROM request_attachments a WHERE a.request_id = r.id) AS attachment_count,
                       mo.id AS my_offer_id, mo.status AS my_offer_status, mo.price_egp AS my_offer_price
                FROM service_requests r
                JOIN categories c ON c.id = r.category_id
                LEFT JOIN offers mo ON mo.request_id = r.id AND mo.technician_id = ?
                WHERE r.status = ? AND r.category_id = ?";
        $params = [$technicianId, RequestStatus::PENDING, $categoryId];
        $area = trim((string) $area);
        if ($area !== '') {
            $sql .= ' AND r.district LIKE ?';
            $params[] = '%' . addcslashes($area, '%_\\') . '%';
        }
        $sql .= " ORDER BY FIELD(r.urgency, 'Emergency', 'Today', 'Within 3 days', 'Flexible'), r.created_at DESC, r.id DESC";

        return $this->withAttachments(array_map([ServiceRequest::class, 'fromRow'], $this->fetchAll($sql, $params)));
    }

    public function openOutsideCategory(int $categoryId): array
    {
        $rows = $this->fetchAll(
            'SELECT r.id, r.customer_id, r.category_id, r.title, r.description, r.urgency, r.status, r.budget_egp,
                    r.district, r.created_at, c.name AS category_name
             FROM service_requests r JOIN categories c ON c.id = r.category_id
             WHERE r.status = ? AND r.category_id <> ?
             ORDER BY c.name, r.created_at DESC',
            [RequestStatus::PENDING, $categoryId]
        );
        return array_map([ServiceRequest::class, 'fromRow'], $rows);
    }

    public function jobsForTechnician(int $technicianId, array $statuses): array
    {
        $statuses = array_values(array_intersect($statuses, RequestStatus::ALL));
        if ($statuses === []) {
            return [];
        }
        $in = implode(', ', array_fill(0, count($statuses), '?'));
        $rows = $this->fetchAll(
            "SELECT r.*, c.name AS category_name, cu.full_name AS customer_name, cu.phone AS customer_phone,
                    cp.address AS customer_address, ao.includes_materials,
                    rv.id AS review_id, rv.rating AS review_rating, rv.comment AS review_comment, rv.is_hidden AS review_hidden
             FROM service_requests r
             JOIN categories c ON c.id = r.category_id
             JOIN users cu ON cu.id = r.customer_id
             LEFT JOIN customer_profiles cp ON cp.user_id = cu.id
             LEFT JOIN offers ao ON ao.id = r.accepted_offer_id
             LEFT JOIN reviews rv ON rv.request_id = r.id
             WHERE r.assigned_technician_id = ? AND r.status IN ({$in})
             ORDER BY FIELD(r.status, 'in_progress', 'accepted', 'completed'), COALESCE(r.completed_at, r.updated_at) DESC, r.id DESC",
            [$technicianId, ...$statuses]
        );
        return $this->withAttachments(array_map([ServiceRequest::class, 'fromRow'], $rows));
    }

    public function startJob(int $id, int $technicianId): bool
    {
        return $this->execute(
            'UPDATE service_requests SET status = ? WHERE id = ? AND assigned_technician_id = ? AND status = ?',
            [RequestStatus::IN_PROGRESS, $id, $technicianId, RequestStatus::ACCEPTED]
        ) === 1;
    }

    public function completeJob(int $id, int $technicianId): bool
    {
        return (bool) $this->db->transaction(function () use ($id, $technicianId): bool {
            $updated = $this->execute(
                'UPDATE service_requests SET status = ?, completed_at = NOW() WHERE id = ? AND assigned_technician_id = ? AND status = ?',
                [RequestStatus::COMPLETED, $id, $technicianId, RequestStatus::IN_PROGRESS]
            );
            if ($updated !== 1) {
                return false;
            }
            $this->execute('UPDATE technician_profiles SET completed_jobs = completed_jobs + 1 WHERE user_id = ?', [$technicianId]);
            return true;
        });
    }

    /**
     * Load photos for a list of requests with one query.
     *
     * @param ServiceRequest[] $requests
     * @return ServiceRequest[]
     */
    private function withAttachments(array $requests): array
    {
        if ($requests === []) {
            return [];
        }
        $ids = array_map(static fn (ServiceRequest $r): int => (int) $r->id(), $requests);
        $in = implode(', ', array_fill(0, count($ids), '?'));
        $byRequest = [];
        foreach ($this->fetchAll("SELECT * FROM request_attachments WHERE request_id IN ({$in}) ORDER BY id", $ids) as $row) {
            $byRequest[(int) $row['request_id']][] = RequestAttachment::fromRow($row);
        }
        foreach ($requests as $request) {
            $request->setAttachments($byRequest[(int) $request->id()] ?? []);
        }
        return $requests;
    }

    public function attachments(int $requestId): array
    {
        $rows = $this->fetchAll('SELECT * FROM request_attachments WHERE request_id = ? ORDER BY id', [$requestId]);
        return array_map([RequestAttachment::class, 'fromRow'], $rows);
    }

    public function addAttachment(RequestAttachment $attachment): RequestAttachment
    {
        $this->execute(
            'INSERT INTO request_attachments (request_id, file_path, original_name, mime, size_bytes) VALUES (?, ?, ?, ?, ?)',
            [
                $attachment->requestId(),
                $attachment->filePath(),
                $attachment->originalName(),
                $attachment->mime(),
                $attachment->sizeBytes(),
            ]
        );
        $row = $this->fetchOne('SELECT * FROM request_attachments WHERE id = ?', [(int) $this->pdo()->lastInsertId()]);
        return $row === null ? $attachment : RequestAttachment::fromRow($row);
    }

    public function removeAttachment(int $attachmentId, int $requestId): ?RequestAttachment
    {
        $row = $this->fetchOne('SELECT * FROM request_attachments WHERE id = ? AND request_id = ?', [$attachmentId, $requestId]);
        if ($row === null) {
            return null;
        }
        $this->execute('DELETE FROM request_attachments WHERE id = ?', [$attachmentId]);
        return RequestAttachment::fromRow($row);
    }
}
