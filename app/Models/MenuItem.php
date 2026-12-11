<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * One entry of the dynamic menu. parent_id points at another MenuItem (self reference);
 * children are attached by MenuService::buildTree().
 */
final class MenuItem extends Model
{
    /** Icon names the icon() helper can draw; the Menu Manager offers exactly these. */
    public const ICONS = [
        'dashboard', 'requests', 'plus', 'list', 'user', 'users', 'search', 'briefcase', 'tool', 'grid',
        'tag', 'star', 'shield', 'settings', 'menu', 'log', 'bell', 'check', 'eye', 'lock',
    ];

    /** @var MenuItem[] */
    private array $children = [];
    private bool $active = false;

    public function __construct(
        private ?int $id,
        private ?int $parentId,
        private ?int $roleId,
        private string $label,
        private ?string $route = null,
        private ?string $icon = null,
        private int $sortOrder = 0,
        private bool $enabled = true
    ) {
    }

    public static function fromRow(array $row): static
    {
        return new static(
            self::intOrNull($row, 'id'),
            self::intOrNull($row, 'parent_id'),
            self::intOrNull($row, 'role_id'),
            (string) $row['label'],
            isset($row['route']) && $row['route'] !== '' ? (string) $row['route'] : null,
            self::stringOrNull($row, 'icon'),
            (int) ($row['sort_order'] ?? 0),
            (bool) ($row['is_active'] ?? true)
        );
    }

    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'parent_id'  => $this->parentId,
            'role_id'    => $this->roleId,
            'label'      => $this->label,
            'route'      => $this->route,
            'icon'       => $this->icon,
            'sort_order' => $this->sortOrder,
            'is_active'  => $this->enabled,
            'active'     => $this->active,
            'children'   => array_map(static fn (MenuItem $c): array => $c->toArray(), $this->children),
        ];
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function parentId(): ?int
    {
        return $this->parentId;
    }

    public function roleId(): ?int
    {
        return $this->roleId;
    }

    public function label(): string
    {
        return $this->label;
    }

    public function route(): ?string
    {
        return $this->route;
    }

    public function icon(): ?string
    {
        return $this->icon;
    }

    public function sortOrder(): int
    {
        return $this->sortOrder;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /** @return MenuItem[] */
    public function children(): array
    {
        return $this->children;
    }

    public function hasChildren(): bool
    {
        return $this->children !== [];
    }

    public function addChild(MenuItem $child): void
    {
        $this->children[] = $child;
    }

    /** @param MenuItem[] $children */
    public function setChildren(array $children): void
    {
        $this->children = $children;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function markActive(bool $active = true): void
    {
        $this->active = $active;
    }
}
