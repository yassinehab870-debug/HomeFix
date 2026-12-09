<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Models\Category;
use App\Repositories\CategoryRepositoryInterface;

final class FakeCategoryRepository implements CategoryRepositoryInterface
{
    /** @param Category[] $categories */
    public function __construct(private array $categories = [])
    {
        if ($this->categories === []) {
            $this->categories = [new Category(1, 'Plumbing'), new Category(2, 'Electrical'), new Category(9, 'Retired', null, 'maintenance', false)];
        }
    }

    public function allActive(): array
    {
        return array_values(array_filter($this->categories, static fn (Category $c): bool => $c->isActive()));
    }

    public function findActive(int $id): ?Category
    {
        foreach ($this->allActive() as $category) {
            if ($category->id() === $id) {
                return $category;
            }
        }
        return null;
    }
}
