<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\MenuItem;
use App\Models\User;
use App\Services\MenuService;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryMenuRepository;

final class MenuServiceTest extends TestCase
{
    /** @return MenuItem[] flat rows in deliberately mixed order */
    private function rows(): array
    {
        return [
            new MenuItem(4, 2, 1, 'My Requests', '/customer/requests', 'list', 20),
            new MenuItem(1, null, 1, 'Dashboard', '/customer/dashboard', 'dashboard', 10),
            new MenuItem(3, 2, 1, 'New Request', '/customer/requests/new', 'plus', 10),
            new MenuItem(2, null, 1, 'Requests', null, 'requests', 20),
            new MenuItem(5, null, null, 'Account', null, 'user', 90),
            new MenuItem(6, 5, null, 'Profile', '/profile', 'user', 10),
            new MenuItem(7, null, 3, 'Admin Only', '/admin/dashboard', null, 10),
            new MenuItem(8, null, 1, 'Empty Heading', null, null, 50),
            new MenuItem(9, 99, 1, 'Orphan', '/orphan', null, 10),
            new MenuItem(10, 11, 1, 'Cycle A', '/a', null, 10),
            new MenuItem(11, 10, 1, 'Cycle B', '/b', null, 10),
        ];
    }

    /** @param MenuItem[] $items  @return array<int, mixed> */
    private function labels(array $items): array
    {
        return array_map(
            fn (MenuItem $i) => $i->hasChildren() ? [$i->label() => $this->labels($i->children())] : $i->label(),
            $items
        );
    }

    public function testBuildsSortedTreeFromSelfReferencingRows(): void
    {
        $tree = MenuService::buildTree($this->rows());

        // sort_order 10, 10 (id 1 < 7), 20, 90
        self::assertSame([
            'Dashboard',
            'Admin Only',
            ['Requests' => ['New Request', 'My Requests']],
            ['Account' => ['Profile']],
        ], $this->labels($tree));
    }

    public function testHidesEmptyHeadingsOrphansAndCycles(): void
    {
        $flat = json_encode(array_map(static fn (MenuItem $i) => $i->toArray(), MenuService::buildTree($this->rows())));

        self::assertStringNotContainsString('Empty Heading', (string) $flat);
        self::assertStringNotContainsString('Orphan', (string) $flat);
        self::assertStringNotContainsString('Cycle', (string) $flat);
    }

    public function testForRoleFiltersByRoleAndKeepsSharedItems(): void
    {
        $service = new MenuService(new InMemoryMenuRepository($this->rows()));

        self::assertSame(
            ['Dashboard', ['Requests' => ['New Request', 'My Requests']], ['Account' => ['Profile']]],
            $this->labels($service->forRole(User::ROLE_CUSTOMER, '/customer/dashboard'))
        );
        self::assertSame(['Admin Only', ['Account' => ['Profile']]], $this->labels($service->forRole(User::ROLE_ADMIN, '/')));
    }

    public function testMarksBestMatchingItemAndItsAncestors(): void
    {
        $service = new MenuService(new InMemoryMenuRepository($this->rows()));
        $tree = $service->forRole(User::ROLE_CUSTOMER, '/customer/requests/new');

        [$dashboard, $requests] = $tree;
        [$new, $mine] = $requests->children();

        self::assertFalse($dashboard->isActive());
        self::assertTrue($requests->isActive(), 'Parent heading is highlighted');
        self::assertTrue($new->isActive(), 'Exact match wins');
        self::assertFalse($mine->isActive(), '/customer/requests is only a shorter prefix');
    }

    public function testPrefixMatchHighlightsSectionForDetailPages(): void
    {
        $service = new MenuService(new InMemoryMenuRepository($this->rows()));
        $tree = $service->forRole(User::ROLE_CUSTOMER, '/customer/requests/42');

        self::assertTrue($tree[1]->children()[1]->isActive(), 'My Requests covers /customer/requests/{id}');
        self::assertFalse($tree[1]->children()[0]->isActive());
    }

    public function testDisabledItemsAreExcluded(): void
    {
        $rows = [new MenuItem(1, null, 1, 'Hidden', '/x', null, 10, false), new MenuItem(2, null, 1, 'Shown', '/y', null, 20)];
        $service = new MenuService(new InMemoryMenuRepository($rows));

        self::assertSame(['Shown'], $this->labels($service->forRole(1, '/')));
    }

    public function testTreeHelpersSurviveACycleInTheData(): void
    {
        $items = [
            new MenuItem(1, null, 1, 'Root', null),
            new MenuItem(2, 1, 1, 'Child', null),
            new MenuItem(3, 2, 1, 'Grandchild', '/g'),
            new MenuItem(10, 11, 1, 'Loop A', '/a'),
            new MenuItem(11, 10, 1, 'Loop B', '/b'),
        ];

        self::assertSame([2, 3], MenuService::descendantIds($items, 1));
        self::assertSame([11], MenuService::descendantIds($items, 10), 'Visited set stops the loop');
        self::assertTrue(MenuService::wouldCreateCycle($items, 1, 3));
        self::assertTrue(MenuService::wouldCreateCycle($items, 1, 1));
        self::assertFalse(MenuService::wouldCreateCycle($items, 3, 1));
        self::assertFalse(MenuService::wouldCreateCycle($items, 3, null));
        self::assertSame(3, MenuService::levelOf($items, 3));
        self::assertSame(2, MenuService::levelOf($items, 10), 'Walk stops at the loop');
        self::assertSame(3, MenuService::subtreeHeight($items, 1));
        self::assertSame(1, MenuService::subtreeHeight($items, 3));

        $pruned = MenuService::buildTree([new MenuItem(1, null, 1, 'Empty heading', null)]);
        $kept = MenuService::buildTree([new MenuItem(1, null, 1, 'Empty heading', null)], null, 0, false);
        self::assertSame([], $pruned);
        self::assertCount(1, $kept, 'The Menu Manager keeps empty headings');
    }
}
