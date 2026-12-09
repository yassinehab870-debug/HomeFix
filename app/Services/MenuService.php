<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\MenuItem;
use App\Repositories\MenuRepositoryInterface;

/**
 * Dynamic menu built from the self-referencing menu_items table.
 *
 * buildTree() turns the flat rows into a tree by following parent_id recursively;
 * markActive() highlights the item for the current page and all of its ancestors.
 */
final class MenuService
{
    private const MAX_DEPTH = 5;

    public function __construct(private MenuRepositoryInterface $menus)
    {
    }

    /** @return MenuItem[] the role's menu tree with the current page marked */
    public function forRole(int $roleId, string $currentPath): array
    {
        $tree = self::buildTree($this->menus->activeForRole($roleId));
        self::markActive($tree, $currentPath);

        return $tree;
    }

    /**
     * Recursively attaches children to parents. Items whose parent is missing (disabled or
     * of another role) are dropped together with their subtree; cycles can never be reached
     * from a root, so they are dropped as well.
     *
     * @param MenuItem[] $items flat list
     * @return MenuItem[] roots, each with its children, sorted by sort_order then id
     */
    public static function buildTree(array $items, ?int $parentId = null, int $depth = 0): array
    {
        if ($depth >= self::MAX_DEPTH) {
            return [];
        }

        $level = array_values(array_filter($items, static fn (MenuItem $item): bool => $item->parentId() === $parentId));
        usort($level, static fn (MenuItem $a, MenuItem $b): int => [$a->sortOrder(), $a->id()] <=> [$b->sortOrder(), $b->id()]);

        foreach ($level as $item) {
            $item->setChildren(self::buildTree($items, $item->id(), $depth + 1));
        }

        // A heading (no route) with no children leads nowhere: hide it.
        return array_values(array_filter($level, static fn (MenuItem $item): bool => $item->route() !== null || $item->hasChildren()));
    }

    /**
     * Marks the item whose route best matches the path (exact, or the longest route that is a
     * path prefix) and every ancestor of it.
     *
     * @param MenuItem[] $tree
     */
    public static function markActive(array $tree, string $path): void
    {
        $path = '/' . trim($path, '/');
        $best = null;
        foreach (self::flatten($tree) as $item) {
            $route = $item->route();
            if ($route === null) {
                continue;
            }
            $route = '/' . trim($route, '/');
            $matches = $path === $route || str_starts_with($path, rtrim($route, '/') . '/');
            if ($matches && ($best === null || strlen($route) > strlen((string) $best->route()))) {
                $best = $item;
            }
        }
        if ($best !== null) {
            self::markPath($tree, $best);
        }
    }

    /** @param MenuItem[] $items  @return MenuItem[] */
    private static function flatten(array $items): array
    {
        $flat = [];
        foreach ($items as $item) {
            $flat[] = $item;
            array_push($flat, ...self::flatten($item->children()));
        }
        return $flat;
    }

    /** @param MenuItem[] $items  @return bool whether $target is in this subtree */
    private static function markPath(array $items, MenuItem $target): bool
    {
        foreach ($items as $item) {
            if ($item === $target || self::markPath($item->children(), $target)) {
                $item->markActive();
                return true;
            }
        }
        return false;
    }
}
