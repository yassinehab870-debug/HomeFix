<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Category;

final class CategoryRepository extends Repository implements CategoryRepositoryInterface
{
    public function allActive(): array
    {
        return array_map(
            static fn (array $row): Category => Category::fromRow($row),
            $this->fetchAll('SELECT * FROM categories WHERE is_active = 1 ORDER BY name')
        );
    }

    public function findActive(int $id): ?Category
    {
        $row = $this->fetchOne('SELECT * FROM categories WHERE id = ? AND is_active = 1', [$id]);
        return $row === null ? null : Category::fromRow($row);
    }
}
