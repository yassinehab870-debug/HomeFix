<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;

/** Read-only counters for the three dashboards. */
final class StatsRepository extends Repository
{
    /** @return array{total: int, pending: int, assigned: int, completed: int} */
    public function forCustomer(int $userId): array
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status = 'pending'), 0) AS pending,
                    COALESCE(SUM(status IN ('accepted', 'in_progress')), 0) AS assigned,
                    COALESCE(SUM(status = 'completed'), 0) AS completed
             FROM service_requests WHERE customer_id = ?",
            [$userId]
        ) ?? [];

        return array_map('intval', $row + ['total' => 0, 'pending' => 0, 'assigned' => 0, 'completed' => 0]);
    }

    /** @return array{open_in_specialty: int, active_offers: int, assigned: int, completed: int} */
    public function forTechnician(int $userId, int $categoryId): array
    {
        $row = $this->fetchOne(
            "SELECT
                (SELECT COUNT(*) FROM service_requests WHERE category_id = ? AND status = 'pending') AS open_in_specialty,
                (SELECT COUNT(*) FROM offers WHERE technician_id = ? AND status = 'pending') AS active_offers,
                (SELECT COUNT(*) FROM service_requests WHERE assigned_technician_id = ? AND status IN ('accepted', 'in_progress')) AS assigned,
                (SELECT COUNT(*) FROM service_requests WHERE assigned_technician_id = ? AND status = 'completed') AS completed",
            [$categoryId, $userId, $userId, $userId]
        ) ?? [];

        return array_map('intval', $row);
    }

    /** @return array<string, int> */
    public function forAdmin(): array
    {
        $row = $this->fetchOne(
            "SELECT
                (SELECT COUNT(*) FROM users WHERE role_id = :c) AS customers,
                (SELECT COUNT(*) FROM users WHERE role_id = :c2 AND status = 'active') AS active_customers,
                (SELECT COUNT(*) FROM users WHERE role_id = :t) AS technicians,
                (SELECT COUNT(*) FROM technician_profiles WHERE is_verified = 1) AS verified_technicians,
                (SELECT COUNT(*) FROM technician_profiles tp JOIN users u ON u.id = tp.user_id
                  WHERE tp.is_verified = 0 AND u.status = 'active') AS pending_technicians,
                (SELECT COUNT(*) FROM service_requests) AS requests,
                (SELECT COUNT(*) FROM service_requests WHERE status = 'completed') AS completed,
                (SELECT COUNT(*) FROM service_requests WHERE status = 'cancelled') AS cancelled,
                (SELECT COUNT(*) FROM service_requests WHERE status = 'pending') AS pending,
                (SELECT COUNT(*) FROM service_requests WHERE status IN ('accepted', 'in_progress')) AS assigned,
                (SELECT COUNT(*) FROM users WHERE role_id = :a) AS admins",
            [':c' => User::ROLE_CUSTOMER, ':c2' => User::ROLE_CUSTOMER, ':t' => User::ROLE_TECHNICIAN, ':a' => User::ROLE_ADMIN]
        ) ?? [];

        return array_map('intval', $row);
    }

    /**
     * Figures shown on the public landing page (replaces the Phase 1 hard-coded claims).
     *
     * @return array{verified_technicians: int, completed: int, reviews: int, average_rating: ?float}
     */
    public function forPublic(): array
    {
        $row = $this->fetchOne(
            "SELECT
                (SELECT COUNT(*) FROM technician_profiles tp JOIN users u ON u.id = tp.user_id
                  WHERE tp.is_verified = 1 AND u.status = 'active') AS verified_technicians,
                (SELECT COUNT(*) FROM service_requests WHERE status = 'completed') AS completed,
                (SELECT COUNT(*) FROM reviews) AS reviews,
                (SELECT AVG(rating) FROM reviews) AS average_rating"
        ) ?? [];

        return [
            'verified_technicians' => (int) ($row['verified_technicians'] ?? 0),
            'completed'            => (int) ($row['completed'] ?? 0),
            'reviews'              => (int) ($row['reviews'] ?? 0),
            'average_rating'       => isset($row['average_rating']) ? round((float) $row['average_rating'], 1) : null,
        ];
    }
}
