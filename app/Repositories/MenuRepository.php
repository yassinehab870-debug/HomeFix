<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\MenuItem;

final class MenuRepository extends Repository implements MenuRepositoryInterface
{
    public function activeForRole(int $roleId): array
    {
        return $this->items(
            'SELECT * FROM menu_items WHERE is_active = 1 AND (role_id = ? OR role_id IS NULL) ORDER BY sort_order, id',
            [$roleId]
        );
    }

    public function all(): array
    {
        return $this->items('SELECT * FROM menu_items ORDER BY sort_order, id');
    }

    public function findById(int $id): ?MenuItem
    {
        $row = $this->fetchOne('SELECT * FROM menu_items WHERE id = ?', [$id]);
        return $row === null ? null : MenuItem::fromRow($row);
    }

    public function create(MenuItem $item): MenuItem
    {
        $this->execute(
            'INSERT INTO menu_items (parent_id, role_id, label, route, icon, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $item->parentId(),
                $item->roleId(),
                $item->label(),
                $item->route(),
                $item->icon(),
                $item->sortOrder(),
                (int) $item->isEnabled(),
            ]
        );
        return $this->findById((int) $this->pdo()->lastInsertId()) ?? $item;
    }

    public function update(MenuItem $item): void
    {
        $this->execute(
            'UPDATE menu_items SET parent_id = ?, role_id = ?, label = ?, route = ?, icon = ?, sort_order = ?, is_active = ? WHERE id = ?',
            [
                $item->parentId(),
                $item->roleId(),
                $item->label(),
                $item->route(),
                $item->icon(),
                $item->sortOrder(),
                (int) $item->isEnabled(),
                $item->id(),
            ]
        );
    }

    public function setActive(int $id, bool $active): void
    {
        $this->execute('UPDATE menu_items SET is_active = ? WHERE id = ?', [(int) $active, $id]);
    }

    public function setSortOrder(int $id, int $sortOrder): void
    {
        $this->execute('UPDATE menu_items SET sort_order = ? WHERE id = ?', [$sortOrder, $id]);
    }

    public function delete(int $id): bool
    {
        // MySQL cannot read the target table in a DELETE subquery, so check first.
        if ((int) $this->scalar('SELECT COUNT(*) FROM menu_items WHERE parent_id = ?', [$id]) > 0) {
            return false;
        }
        return $this->execute('DELETE FROM menu_items WHERE id = ?', [$id]) > 0;
    }

    /** @param array<int, mixed> $params  @return MenuItem[] */
    private function items(string $sql, array $params = []): array
    {
        return array_map(static fn (array $row): MenuItem => MenuItem::fromRow($row), $this->fetchAll($sql, $params));
    }
}
