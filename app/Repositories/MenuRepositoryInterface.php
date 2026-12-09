<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\MenuItem;

interface MenuRepositoryInterface
{
    /** @return MenuItem[] enabled items for the role plus shared items (role_id NULL), flat */
    public function activeForRole(int $roleId): array;
}
