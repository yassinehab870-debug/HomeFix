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

    public function cancel(int $id, int $cancelledBy, ?string $reason): bool
    {
        return (bool) $this->db->transaction(function () use ($id, $cancelledBy, $reason): bool {
            $updated = $this->execute(
                "UPDATE service_requests SET status = ?, cancelled_by = ?, cancel_reason = ?
                 WHERE id = ? AND status IN (?, ?)",
                [RequestStatus::CANCELLED, $cancelledBy, $reason, $id, RequestStatus::PENDING, RequestStatus::ACCEPTED]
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

    public function attachments(int $requestId): array
    {
        $rows = $this->fetchAll('SELECT * FROM request_attachments WHERE request_id = ? ORDER BY id', [$requestId]);
        return array_map([RequestAttachment::class, 'fromRow'], $rows);
    }

    public function addAttachment(RequestAttachment $attachment): RequestAttachment
    {
        $this->execute(
            'INSERT INTO request_attachments (request_id, file_path, original_name, mime, size_bytes) VALUES (?, ?, ?, ?, ?)',
            [$attachment->requestId(), $attachment->filePath(), $attachment->originalName(), $attachment->mime(), $attachment->sizeBytes()]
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
