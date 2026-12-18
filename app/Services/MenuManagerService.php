<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessRuleException;
use App\Core\HttpException;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Events\AdminActionPerformed;
use App\Events\EventDispatcher;
use App\Models\AuditLog;
use App\Models\MenuItem;
use App\Models\User;
use App\Repositories\MenuRepositoryInterface;
use App\Support\Text;

/**
 * FR-4.6 Menu Manager: admin CRUD on the self-referencing menu_items table. Choosing a
 * parent is checked so the tree never loops (an item cannot go under itself or its own
 * sub-items), never mixes roles, and never gets deeper than MAX_LEVELS.
 * Changes show in every dashboard on the next page load.
 */
final class MenuManagerService
{
    public const MAX_LEVELS = 3;

    public const CYCLE = 'An item cannot be placed under itself or one of its own sub-items.';
    public const TOO_DEEP = 'Menus can be at most 3 levels deep. Choose a higher parent.';
    public const HAS_CHILDREN = 'This item still has sub-items. Move or delete them first.';
    public const ROUTE_FORMAT = 'Route must be an app path such as /admin/requests (letters, numbers, / - _ only).';

    public function __construct(private MenuRepositoryInterface $menus, private EventDispatcher $events)
    {
    }

    /**
     * Everything the Menu Manager page shows.
     *
     * @return array{tree: MenuItem[], options: array<int, array{item: MenuItem, level: int}>, blocked: array<int, int[]>}
     */
    public function overview(): array
    {
        $items = $this->menus->all();
        $tree = MenuService::buildTree($items, null, 0, false);

        $options = [];
        $walk = static function (array $nodes, int $level) use (&$walk, &$options): void {
            foreach ($nodes as $node) {
                $options[] = ['item' => $node, 'level' => $level];
                $walk($node->children(), $level + 1);
            }
        };
        $walk($tree, 1);

        // For each item, the parents that would create a loop: itself and its descendants.
        $blocked = [];
        foreach ($items as $item) {
            $id = (int) $item->id();
            $blocked[$id] = [$id, ...MenuService::descendantIds($items, $id)];
        }

        return ['tree' => $tree, 'options' => $options, 'blocked' => $blocked];
    }

    /** @param array<string, mixed> $input label, route, icon, role_id, parent_id, sort_order, is_active */
    public function create(User $admin, array $input): MenuItem
    {
        $items = $this->menus->all();
        $data = $this->validate($input, $items, null);
        if ($data['sort_order'] === null) {
            $data['sort_order'] = $this->nextSortOrder($items, $data['parent_id'], $data['role_id']);
        }

        $item = $this->menus->create(new MenuItem(
            null, $data['parent_id'], $data['role_id'], $data['label'], $data['route'], $data['icon'], $data['sort_order'], $data['is_active']
        ));
        $this->events->dispatch(new AdminActionPerformed(
            $admin,
            AuditLog::MENU_CREATE,
            AuditLog::TARGET_MENU,
            $item->id()
        ));

        return $item;
    }

    /** @param array<string, mixed> $input same fields as create() */
    public function update(User $admin, int $id, array $input): MenuItem
    {
        $current = $this->find($id);
        $items = $this->menus->all();
        $data = $this->validate($input, $items, $current);

        $this->menus->update(new MenuItem(
            $id, $data['parent_id'], $data['role_id'], $data['label'], $data['route'], $data['icon'],
            $data['sort_order'] ?? $current->sortOrder(), $data['is_active']
        ));
        $this->events->dispatch(new AdminActionPerformed($admin, AuditLog::MENU_UPDATE, AuditLog::TARGET_MENU, $id));

        return $this->find($id);
    }

    /** Disable hides the item and everything under it from the live menu; enable shows it again. */
    public function toggle(User $admin, int $id): MenuItem
    {
        $item = $this->find($id);
        $this->menus->setActive($id, !$item->isEnabled());
        $this->events->dispatch(new AdminActionPerformed(
            $admin,
            $item->isEnabled() ? AuditLog::MENU_DISABLE : AuditLog::MENU_ENABLE,
            AuditLog::TARGET_MENU,
            $id
        ));

        return $this->find($id);
    }

    /**
     * Swap the item with its neighbour among siblings (same parent, same role).
     * Returns false when it is already first (up) or last (down).
     */
    public function move(User $admin, int $id, string $direction): bool
    {
        if (!in_array($direction, ['up', 'down'], true)) {
            throw new HttpException(400);
        }
        $item = $this->find($id);
        $siblings = array_values(array_filter(
            $this->menus->all(),
            static fn (MenuItem $m): bool => $m->parentId() === $item->parentId() && $m->roleId() === $item->roleId()
        ));
        usort(
            $siblings,
            static fn (MenuItem $a, MenuItem $b): int => [$a->sortOrder(), $a->id()] <=> [$b->sortOrder(), $b->id()]
        );

        $ids = array_map(static fn (MenuItem $m): int => (int) $m->id(), $siblings);
        $index = (int) array_search($id, $ids, true);
        $swap = $direction === 'up' ? $index - 1 : $index + 1;
        if (!isset($ids[$swap])) {
            return false;
        }

        // Renumber 10, 20, 30… with the two items exchanged, so equal sort orders cannot block a move.
        [$ids[$index], $ids[$swap]] = [$ids[$swap], $ids[$index]];
        foreach ($ids as $position => $siblingId) {
            $this->menus->setSortOrder($siblingId, ($position + 1) * 10);
        }
        $this->events->dispatch(new AdminActionPerformed($admin, AuditLog::MENU_MOVE, AuditLog::TARGET_MENU, $id, 'Moved ' . $direction . '.'));

        return true;
    }

    public function delete(User $admin, int $id): MenuItem
    {
        $item = $this->find($id);
        if (!$this->menus->delete($id)) {
            throw new BusinessRuleException(self::HAS_CHILDREN);
        }
        $this->events->dispatch(new AdminActionPerformed($admin, AuditLog::MENU_DELETE, AuditLog::TARGET_MENU, $id, sprintf('Deleted "%s".', $item->label())));

        return $item;
    }

    private function find(int $id): MenuItem
    {
        return $this->menus->findById($id) ?? throw new HttpException(404);
    }

    /**
     * Field rules first, then the tree rules (cycle, role, depth).
     *
     * @param array<string, mixed> $input
     * @param MenuItem[] $items
     * @return array{label: string, route: ?string, icon: ?string, role_id: ?int, parent_id: ?int, sort_order: ?int, is_active: bool}
     */
    private function validate(array $input, array $items, ?MenuItem $current): array
    {
        $byId = [];
        foreach ($items as $item) {
            $byId[(int) $item->id()] = $item;
        }

        $this->checkFields($input, $byId);
        $data = self::normalise($input);

        $errors = $this->placementErrors($items, $byId, $current?->id(), $data);
        if ($errors !== []) {
            throw new ValidationException($errors, $input);
        }

        return $data;
    }

    /**
     * Field rules (format, allowed values, parent exists).
     *
     * @param array<string, mixed> $input
     * @param array<int, MenuItem> $byId
     */
    private function checkFields(array $input, array $byId): void
    {
        Validator::make($input, [
            'label'      => 'required|max_length:60',
            'route'      => ['nullable', 'max_length:150', static fn ($value): ?string => preg_match('#^/[A-Za-z0-9_\-/]*$#', (string) $value) === 1
                ? null : self::ROUTE_FORMAT],
            'icon'       => 'nullable|in:' . implode(',', MenuItem::ICONS),
            'role_id'    => 'nullable|in:' . implode(',', array_keys(User::ROLES)),
            'parent_id'  => ['nullable', 'integer', static fn ($value): ?string => isset($byId[(int) $value]) ? null : 'Please choose a parent from the list.'],
            'sort_order' => 'nullable|integer|between:-999,999',
        ], [
            'label'      => 'Label',
            'role_id'    => 'Menu',
            'parent_id'  => 'Parent',
            'sort_order' => 'Order',
        ])->throwIfFailed();
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private static function normalise(array $input): array
    {
        return [
            'label'      => trim((string) $input['label']),
            'route'      => Text::nullable($input['route'] ?? null),
            'icon'       => Text::nullable($input['icon'] ?? null),
            'role_id'    => self::intOrNull($input['role_id'] ?? null),
            'parent_id'  => self::intOrNull($input['parent_id'] ?? null),
            'sort_order' => self::intOrNull($input['sort_order'] ?? null),
            'is_active'  => in_array($input['is_active'] ?? null, ['1', 'on', 'yes', 'true', true, 1], true),
        ];
    }

    /**
     * Tree rules: no cycle, same menu as the parent, at most MAX_LEVELS deep, children keep their menu.
     *
     * @param MenuItem[] $items
     * @param array<int, MenuItem> $byId
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    private function placementErrors(array $items, array $byId, ?int $id, array $data): array
    {
        $errors = [];
        $parent = $data['parent_id'] === null ? null : $byId[$data['parent_id']];

        if ($id !== null && MenuService::wouldCreateCycle($items, $id, $data['parent_id'])) {
            $errors['parent_id'] = self::CYCLE;
        } elseif ($parent !== null && $parent->roleId() !== null && $parent->roleId() !== $data['role_id']) {
            $errors['parent_id'] = sprintf(
                '"%s" belongs to the %s menu. Choose the same menu for this item, or a parent shared by all roles.',
                $parent->label(),
                User::ROLES[$parent->roleId()]
            );
        } else {
            $parentLevel = $parent === null ? 0 : MenuService::levelOf($items, (int) $parent->id());
            $height = $id === null ? 1 : MenuService::subtreeHeight($items, $id);
            if ($parentLevel + $height > self::MAX_LEVELS) {
                $errors['parent_id'] = self::TOO_DEEP;
            }
        }

        if ($id !== null && $data['role_id'] !== null) {
            foreach ($items as $child) {
                if ($child->parentId() === $id && $child->roleId() !== $data['role_id']) {
                    $errors['role_id'] = 'Some sub-items of this entry belong to another menu. Change them first, or keep this entry shared.';
                    break;
                }
            }
        }

        return $errors;
    }

    /** @param MenuItem[] $items */
    private function nextSortOrder(array $items, ?int $parentId, ?int $roleId): int
    {
        $max = 0;
        foreach ($items as $item) {
            if ($item->parentId() === $parentId && $item->roleId() === $roleId) {
                $max = max($max, $item->sortOrder());
            }
        }
        return min($max + 10, 999);
    }


    private static function intOrNull(mixed $value): ?int
    {
        $value = trim((string) $value);
        return $value === '' ? null : (int) $value;
    }
}
