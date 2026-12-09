<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Category;

interface CategoryRepositoryInterface
{
    /** @return Category[] active categories ordered by name */
    public function allActive(): array;

    public function findActive(int $id): ?Category;
}
