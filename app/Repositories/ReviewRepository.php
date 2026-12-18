<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Review;

final class ReviewRepository extends Repository implements ReviewRepositoryInterface
{
    private const WITH_NAMES = '
        SELECT rv.*, r.title AS request_title, cu.full_name AS customer_name, t.full_name AS technician_name
        FROM reviews rv
        JOIN service_requests r ON r.id = rv.request_id
        JOIN users cu ON cu.id = rv.customer_id
        JOIN users t ON t.id = rv.technician_id';

    public function findByRequest(int $requestId): ?Review
    {
        $row = $this->fetchOne('SELECT * FROM reviews WHERE request_id = ?', [$requestId]);
        return $row === null ? null : Review::fromRow($row);
    }

    public function create(Review $review): Review
    {
        return $this->db->transaction(function () use ($review): Review {
            $this->execute(
                'INSERT INTO reviews (request_id, customer_id, technician_id, rating, comment) VALUES (?, ?, ?, ?, ?)',
                [
                    $review->requestId(),
                    $review->customerId(),
                    $review->technicianId(),
                    $review->rating(),
                    $review->comment(),
                ]
            );
            $this->refreshRating($review->technicianId());
            return $this->findByRequest($review->requestId()) ?? $review;
        });
    }

    public function update(int $id, int $rating, ?string $comment): void
    {
        $this->db->transaction(function () use ($id, $rating, $comment): void {
            $this->execute('UPDATE reviews SET rating = ?, comment = ? WHERE id = ?', [$rating, $comment, $id]);
            $technicianId = (int) $this->scalar('SELECT technician_id FROM reviews WHERE id = ?', [$id]);
            $this->refreshRating($technicianId);
        });
    }

    public function findById(int $id): ?Review
    {
        $row = $this->fetchOne(self::WITH_NAMES . ' WHERE rv.id = ?', [$id]);
        return $row === null ? null : Review::fromRow($row);
    }

    public function allForAdmin(): array
    {
        return array_map([Review::class, 'fromRow'], $this->fetchAll(self::WITH_NAMES . ' ORDER BY rv.created_at DESC, rv.id DESC'));
    }

    public function setHidden(int $id, bool $hidden, ?int $adminId): bool
    {
        return $this->execute(
            'UPDATE reviews SET is_hidden = ?, hidden_by = ? WHERE id = ? AND is_hidden = ?',
            [(int) $hidden, $hidden ? $adminId : null, $id, (int) !$hidden]
        ) > 0;
    }

    /** D5: NULL until the first review; hidden reviews still count. */
    private function refreshRating(int $technicianId): void
    {
        $this->execute(
            'UPDATE technician_profiles tp
             SET tp.rating_avg   = (SELECT ROUND(AVG(r.rating), 2) FROM reviews r WHERE r.technician_id = tp.user_id),
                 tp.rating_count = (SELECT COUNT(*) FROM reviews r WHERE r.technician_id = tp.user_id)
             WHERE tp.user_id = ?',
            [$technicianId]
        );
    }
}
