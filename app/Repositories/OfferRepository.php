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
               tp.is_verified, tp.rating_avg, tp.rating_count, tp.completed_jobs
        FROM offers o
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
