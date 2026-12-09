<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Models\Review;
use App\Repositories\ReviewRepositoryInterface;

final class InMemoryReviewRepository implements ReviewRepositoryInterface
{
    /** @var array<int, Review> */
    public array $reviews = [];

    public function findByRequest(int $requestId): ?Review
    {
        foreach ($this->reviews as $review) {
            if ($review->requestId() === $requestId) {
                return $review;
            }
        }
        return null;
    }

    public function create(Review $review): Review
    {
        $id = count($this->reviews) + 1;
        return $this->reviews[$id] = new Review($id, $review->requestId(), $review->customerId(), $review->technicianId(), $review->rating(), $review->comment());
    }

    public function update(int $id, int $rating, ?string $comment): void
    {
        $old = $this->reviews[$id];
        $this->reviews[$id] = new Review($id, $old->requestId(), $old->customerId(), $old->technicianId(), $rating, $comment, $old->isHidden());
    }
}
