<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\MenuItem;

final class MenuRepository extends Repository implements MenuRepositoryInterface
{
    public function activeForRole(int $roleId): array
    {
        return array_map(
            static fn (array $row): MenuItem => MenuItem::fromRow($row),
            $this->fetchAll(
                'SELECT * FROM menu_items WHERE is_active = 1 AND (role_id = ? OR role_id IS NULL) ORDER BY sort_order, id',
                [$roleId]
            )
        );
    }
}
