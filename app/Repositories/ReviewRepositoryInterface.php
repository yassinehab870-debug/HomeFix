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
}
