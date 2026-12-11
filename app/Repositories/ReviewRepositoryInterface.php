<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Review;

interface ReviewRepositoryInterface
{
    public function findByRequest(int $requestId): ?Review;

    /** Insert and refresh the technician's rating_avg / rating_count in one transaction. */
    public function create(Review $review): Review;

    /** Update rating/comment and refresh the technician's aggregates in one transaction. */
    public function update(int $id, int $rating, ?string $comment): void;

    /** With request title, customer and technician names. */
    public function findById(int $id): ?Review;

    /** @return Review[] FR-4.5: every review, hidden ones included, newest first */
    public function allForAdmin(): array;

    /**
     * Hide or restore. The rating aggregate is not touched: hidden reviews still count (D5).
     * Returns false when the review was already in that state.
     */
    public function setHidden(int $id, bool $hidden, ?int $adminId): bool;
}
