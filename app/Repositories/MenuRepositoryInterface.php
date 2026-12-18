<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\MenuItem;

interface MenuRepositoryInterface
{
    /** @return MenuItem[] enabled items for the role plus shared items (role_id NULL), flat */
    public function activeForRole(int $roleId): array;

    /** @return MenuItem[] FR-4.6: every item of every role, enabled or not, flat */
    public function all(): array;

    public function findById(int $id): ?MenuItem;

    public function create(MenuItem $item): MenuItem;

    /** Saves parent, role, label, route, icon, order and enabled flag. */
    public function update(MenuItem $item): void;

    public function setActive(int $id, bool $active): void;

    public function setSortOrder(int $id, int $sortOrder): void;

    /** Deletes a leaf item; false when it still has sub-items. */
    public function delete(int $id): bool;
}
