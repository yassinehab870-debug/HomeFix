<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Domain\OfferStatus;
use App\Domain\RequestStatus;
use App\Models\Offer;
use App\Models\User;

final class OfferRepository extends Repository implements OfferRepositoryInterface
{
    private const SELECT = "
        SELECT o.*, u.full_name AS technician_name, u.status AS technician_status,
               tp.is_verified, tp.rating_avg, tp.rating_count, tp.completed_jobs,
               r.title AS request_title, r.status AS request_status, r.budget_egp AS request_budget
        FROM offers o
        JOIN service_requests r ON r.id = o.request_id
        JOIN users u ON u.id = o.technician_id
        LEFT JOIN technician_profiles tp ON tp.user_id = u.id";

    public function forRequest(int $requestId): array
    {
        $rows = $this->fetchAll(self::SELECT . ' WHERE o.request_id = ? AND o.status <> ? ORDER BY o.created_at, o.id', [$requestId, OfferStatus::WITHDRAWN]);
        return array_map([Offer::class, 'fromRow'], $rows);
    }

    public function findById(int $id): ?Offer
    {
        $row = $this->fetchOne(self::SELECT . ' WHERE o.id = ?', [$id]);
        return $row === null ? null : Offer::fromRow($row);
    }

    public function forTechnician(int $technicianId): array
    {
        $rows = $this->fetchAll(
            'SELECT o.*, r.title AS request_title, r.status AS request_status, r.budget_egp AS request_budget, c.name AS category_name
             FROM offers o
             JOIN service_requests r ON r.id = o.request_id
             JOIN categories c ON c.id = r.category_id
             WHERE o.technician_id = ?
             ORDER BY FIELD(o.status, \'pending\', \'accepted\', \'rejected\', \'withdrawn\'), o.updated_at DESC, o.id DESC',
            [$technicianId]
        );
        return array_map([Offer::class, 'fromRow'], $rows);
    }

    public function findForTechnician(int $requestId, int $technicianId): ?Offer
    {
        $row = $this->fetchOne(
            'SELECT o.*, r.title AS request_title, r.status AS request_status, r.budget_egp AS request_budget
             FROM offers o JOIN service_requests r ON r.id = o.request_id
             WHERE o.request_id = ? AND o.technician_id = ?',
            [$requestId, $technicianId]
        );
        return $row === null ? null : Offer::fromRow($row);
    }

    public function submit(Offer $offer): Offer
    {
        $this->execute(
            'INSERT INTO offers (request_id, technician_id, price_egp, eta_or_duration, includes_materials, note, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE price_egp = VALUES(price_egp), eta_or_duration = VALUES(eta_or_duration),
                 includes_materials = VALUES(includes_materials), note = VALUES(note), status = VALUES(status)',
            [
                $offer->requestId(),
                $offer->technicianId(),
                $offer->price(),
                $offer->eta(),
                (int) $offer->includesMaterials(),
                $offer->note(),
                OfferStatus::PENDING,
            ]
        );
        return $this->findForTechnician($offer->requestId(), $offer->technicianId()) ?? $offer;
    }

    public function updateTerms(
        int $id,
        int $technicianId,
        float $price,
        string $eta,
        bool $includesMaterials,
        ?string $note
    ): bool {
        $statement = $this->pdo()->prepare(
            'UPDATE offers o JOIN service_requests r ON r.id = o.request_id
             SET o.price_egp = ?, o.eta_or_duration = ?, o.includes_materials = ?, o.note = ?
             WHERE o.id = ? AND o.technician_id = ? AND o.status = ? AND r.status = ?'
        );
        $statement->execute([
            $price,
            $eta,
            (int) $includesMaterials,
            $note,
            $id,
            $technicianId,
            OfferStatus::PENDING,
            RequestStatus::PENDING,
        ]);
        // rowCount is 0 for an unchanged save; confirm the offer is still editable.
        return $statement->rowCount() > 0 || $this->scalar(
            'SELECT COUNT(*) FROM offers o JOIN service_requests r ON r.id = o.request_id
             WHERE o.id = ? AND o.technician_id = ? AND o.status = ? AND r.status = ?',
            [$id, $technicianId, OfferStatus::PENDING, RequestStatus::PENDING]
        ) > 0;
    }

    public function withdraw(int $id, int $technicianId): bool
    {
        return $this->execute(
            'UPDATE offers o JOIN service_requests r ON r.id = o.request_id SET o.status = ?
             WHERE o.id = ? AND o.technician_id = ? AND o.status = ? AND r.status = ?',
            [OfferStatus::WITHDRAWN, $id, $technicianId, OfferStatus::PENDING, RequestStatus::PENDING]
        ) === 1;
    }

    public function accept(int $requestId, int $offerId): ?array
    {
        return $this->db->transaction(function () use ($requestId, $offerId): ?array {
            // Lock the request so two concurrent accepts cannot both succeed.
            $status = $this->scalar('SELECT status FROM service_requests WHERE id = ? FOR UPDATE', [$requestId]);
            if ($status !== RequestStatus::PENDING) {
                return null;
            }
            $offer = $this->fetchOne(
                'SELECT o.technician_id, o.price_egp FROM offers o
                 JOIN users u ON u.id = o.technician_id
                 JOIN technician_profiles tp ON tp.user_id = u.id
                 WHERE o.id = ? AND o.request_id = ? AND o.status = ? AND u.status = ? AND tp.is_verified = 1
                 FOR UPDATE',
                [$offerId, $requestId, OfferStatus::PENDING, User::STATUS_ACTIVE]
            );
            if ($offer === null) {
                return null;
            }

            $rejected = array_map('intval', array_column($this->fetchAll(
                'SELECT technician_id FROM offers WHERE request_id = ? AND id <> ? AND status = ?',
                [$requestId, $offerId, OfferStatus::PENDING]
            ), 'technician_id'));

            $this->execute('UPDATE offers SET status = ? WHERE id = ?', [OfferStatus::ACCEPTED, $offerId]);
            $this->execute(
                'UPDATE offers SET status = ? WHERE request_id = ? AND id <> ? AND status = ?',
                [OfferStatus::REJECTED, $requestId, $offerId, OfferStatus::PENDING]
            );
            $this->execute(
                'UPDATE service_requests SET status = ?, assigned_technician_id = ?, accepted_offer_id = ?, final_price = ? WHERE id = ?',
                [RequestStatus::ACCEPTED, (int) $offer['technician_id'], $offerId, $offer['price_egp'], $requestId]
            );

            return [
                'technician_id' => (int) $offer['technician_id'],
                'price' => (float) $offer['price_egp'],
                'rejected_technicians' => $rejected,
            ];
        });
    }
}
