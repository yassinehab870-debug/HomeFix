<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Models\MenuItem;
use App\Repositories\MenuRepositoryInterface;

final class InMemoryMenuRepository implements MenuRepositoryInterface
{
    /** @param MenuItem[] $items */
    public function __construct(private array $items)
    {
    }

    public function activeForRole(int $roleId): array
    {
        return array_values(array_filter(
            $this->items,
            static fn (MenuItem $i): bool => $i->isEnabled() && ($i->roleId() === null || $i->roleId() === $roleId)
        ));
    }
}
