<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Models\MenuItem;
use App\Repositories\MenuRepositoryInterface;

final class InMemoryMenuRepository implements MenuRepositoryInterface
{
    /** @var array<int, MenuItem> */
    public array $items = [];
    private int $nextId = 1;

    /** @param MenuItem[] $items */
    public function __construct(array $items = [])
    {
        foreach ($items as $item) {
            $this->items[(int) $item->id()] = $item;
            $this->nextId = max($this->nextId, (int) $item->id() + 1);
        }
    }

    public function activeForRole(int $roleId): array
    {
        return array_values(array_filter(
            $this->items,
            static fn (MenuItem $i): bool => $i->isEnabled() && ($i->roleId() === null || $i->roleId() === $roleId)
        ));
    }

    public function all(): array
    {
        return array_values($this->items);
    }

    public function findById(int $id): ?MenuItem
    {
        return $this->items[$id] ?? null;
    }

    public function create(MenuItem $item): MenuItem
    {
        $id = $this->nextId++;
        return $this->items[$id] = self::copy($item, ['id' => $id]);
    }

    public function update(MenuItem $item): void
    {
        $this->items[(int) $item->id()] = self::copy($item);
    }

    public function setActive(int $id, bool $active): void
    {
        $this->items[$id] = self::copy($this->items[$id], ['is_active' => $active]);
    }

    public function setSortOrder(int $id, int $sortOrder): void
    {
        $this->items[$id] = self::copy($this->items[$id], ['sort_order' => $sortOrder]);
    }

    public function delete(int $id): bool
    {
        foreach ($this->items as $item) {
            if ($item->parentId() === $id) {
                return false;
            }
        }
        if (!isset($this->items[$id])) {
            return false;
        }
        unset($this->items[$id]);
        return true;
    }

    /** @param array<string, mixed> $changes */
    private static function copy(MenuItem $item, array $changes = []): MenuItem
    {
        $row = $changes + $item->toArray();
        unset($row['children'], $row['active']);
        return MenuItem::fromRow($row);
    }
}
