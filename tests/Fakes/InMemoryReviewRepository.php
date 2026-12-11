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

    /** @var array<int, ?int> review id => admin who hid it */
    public array $hiddenBy = [];

    public function findById(int $id): ?Review
    {
        return $this->reviews[$id] ?? null;
    }

    public function allForAdmin(): array
    {
        return array_reverse(array_values($this->reviews));
    }

    public function setHidden(int $id, bool $hidden, ?int $adminId): bool
    {
        $old = $this->reviews[$id] ?? null;
        if ($old === null || $old->isHidden() === $hidden) {
            return false;
        }
        $this->reviews[$id] = new Review($id, $old->requestId(), $old->customerId(), $old->technicianId(), $old->rating(), $old->comment(), $hidden);
        $this->hiddenBy[$id] = $hidden ? $adminId : null;
        return true;
    }
}
