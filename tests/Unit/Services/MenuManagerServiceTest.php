<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Core\BusinessRuleException;
use App\Core\ValidationException;
use App\Models\AuditLog;
use App\Models\MenuItem;
use App\Models\User;
use App\Services\MenuManagerService;
use App\Services\MenuService;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryAuditLogRepository;
use Tests\Fakes\InMemoryMenuRepository;
use Tests\Fakes\TestEvents;

/** FR-4.6 Menu Manager: CRUD with cycle prevention on the self-referencing tree. */
final class MenuManagerServiceTest extends TestCase
{
    private InMemoryMenuRepository $menus;
    private InMemoryAuditLogRepository $audit;
    private MenuManagerService $service;
    private User $admin;

    protected function setUp(): void
    {
        // Customer: Dashboard(1), Requests(2) > New Request(3), My Requests(4). Shared: Account(5) > Profile(6).
        // Technician: Find Work(7).
        $this->menus = new InMemoryMenuRepository([
            new MenuItem(1, null, 1, 'Dashboard', '/customer/dashboard', 'dashboard', 10),
            new MenuItem(2, null, 1, 'Requests', null, 'requests', 20),
            new MenuItem(3, 2, 1, 'New Request', '/customer/requests/new', 'plus', 10),
            new MenuItem(4, 2, 1, 'My Requests', '/customer/requests', 'list', 20),
            new MenuItem(5, null, null, 'Account', null, 'user', 90),
            new MenuItem(6, 5, null, 'Profile', '/profile', 'user', 10),
            new MenuItem(7, null, 2, 'Find Work', null, 'search', 20),
        ]);
        $this->audit = new InMemoryAuditLogRepository();
        $this->service = new MenuManagerService($this->menus, TestEvents::dispatcher(null, $this->audit));
        $this->admin = new User(1, User::ROLE_ADMIN, 'HomeFix Admin', 'admin@homefix.com', null, 'x');
    }

    /** @return array<string, string> */
    private function input(array $overrides = []): array
    {
        return $overrides + ['label' => 'History', 'route' => '/customer/history', 'icon' => 'log', 'role_id' => '1', 'parent_id' => '2', 'sort_order' => '', 'is_active' => '1'];
    }

    /** @return array<string, string> */
    private function errors(callable $fn): array
    {
        try {
            $fn();
        } catch (ValidationException $e) {
            return $e->errors();
        }
        self::fail('Expected ValidationException');
    }

    public function testCreateAddsAChildAtTheEndAndAudits(): void
    {
        $item = $this->service->create($this->admin, $this->input());

        self::assertSame(2, $item->parentId());
        self::assertSame(30, $item->sortOrder(), 'Auto order goes after the last sibling');
        self::assertTrue($item->isEnabled());
        self::assertSame([AuditLog::MENU_CREATE], $this->audit->actions());

        $tree = (new MenuService($this->menus))->forRole(User::ROLE_CUSTOMER, '/customer/history');
        self::assertSame(['New Request', 'My Requests', 'History'], array_map(static fn (MenuItem $m) => $m->label(), $tree[1]->children()));
        self::assertTrue($tree[1]->isActive(), 'The new item shows in the live menu at once');
    }

    public function testFieldValidation(): void
    {
        self::assertArrayHasKey('label', $this->errors(fn () => $this->service->create($this->admin, $this->input(['label' => '']))));
        self::assertSame(MenuManagerService::ROUTE_FORMAT, $this->errors(fn () => $this->service->create($this->admin, $this->input(['route' => 'javascript:alert(1)'])))['route']);
        self::assertSame(MenuManagerService::ROUTE_FORMAT, $this->errors(fn () => $this->service->create($this->admin, $this->input(['route' => 'https://evil.example'])))['route']);
        self::assertArrayHasKey('icon', $this->errors(fn () => $this->service->create($this->admin, $this->input(['icon' => 'rocket']))));
        self::assertArrayHasKey('role_id', $this->errors(fn () => $this->service->create($this->admin, $this->input(['role_id' => '9']))));
        self::assertArrayHasKey('parent_id', $this->errors(fn () => $this->service->create($this->admin, $this->input(['parent_id' => '999']))));
        self::assertArrayHasKey('sort_order', $this->errors(fn () => $this->service->create($this->admin, $this->input(['sort_order' => '5000']))));
        self::assertSame([], $this->audit->entries);
    }

    public function testAnItemCannotMoveUnderItselfOrItsDescendant(): void
    {
        $self = $this->errors(fn () => $this->service->update($this->admin, 2, $this->input(['label' => 'Requests', 'route' => '', 'parent_id' => '2'])));
        $child = $this->errors(fn () => $this->service->update($this->admin, 2, $this->input(['label' => 'Requests', 'route' => '', 'parent_id' => '3'])));

        self::assertSame(MenuManagerService::CYCLE, $self['parent_id']);
        self::assertSame(MenuManagerService::CYCLE, $child['parent_id']);
        self::assertNull($this->menus->findById(2)?->parentId(), 'Nothing saved');
    }

    public function testParentMustBeInTheSameMenuOrShared(): void
    {
        $errors = $this->errors(fn () => $this->service->create($this->admin, $this->input(['parent_id' => '7'])));
        self::assertStringContainsString('"Find Work" belongs to the technician menu', $errors['parent_id']);

        $shared = $this->service->create($this->admin, $this->input(['label' => 'Settings', 'route' => '/profile/settings', 'parent_id' => '5']));
        self::assertSame(5, $shared->parentId(), 'A role item may sit under a shared heading');
    }

    public function testChangingRoleIsRefusedWhileChildrenBelongToAnotherMenu(): void
    {
        $errors = $this->errors(fn () => $this->service->update($this->admin, 2, $this->input(['label' => 'Requests', 'route' => '', 'parent_id' => '', 'role_id' => '2'])));
        self::assertArrayHasKey('role_id', $errors);
    }

    public function testDepthIsLimitedToThreeLevels(): void
    {
        $level3 = $this->service->create($this->admin, $this->input(['label' => 'Drafts', 'route' => '/customer/drafts', 'parent_id' => '3']));
        self::assertSame(3, MenuService::levelOf($this->menus->all(), (int) $level3->id()));

        $tooDeep = $this->errors(fn () => $this->service->create($this->admin, $this->input(['label' => 'Old', 'route' => '/customer/old', 'parent_id' => (string) $level3->id()])));
        self::assertSame(MenuManagerService::TOO_DEEP, $tooDeep['parent_id']);

        // Moving the 3-level "Requests" subtree under Dashboard would make 4 levels.
        $subtree = $this->errors(fn () => $this->service->update($this->admin, 2, $this->input(['label' => 'Requests', 'route' => '', 'parent_id' => '1'])));
        self::assertSame(MenuManagerService::TOO_DEEP, $subtree['parent_id']);
    }

    public function testUpdateSavesAllFields(): void
    {
        $item = $this->service->update($this->admin, 4, $this->input(['label' => 'Request History', 'route' => '/customer/requests', 'icon' => 'list', 'sort_order' => '5', 'is_active' => '']));

        self::assertSame('Request History', $item->label());
        self::assertSame(5, $item->sortOrder());
        self::assertFalse($item->isEnabled(), 'Unchecked box hides the item');
        self::assertSame(AuditLog::MENU_UPDATE, $this->audit->last()?->action());
    }

    public function testToggleHidesTheItemAndItsSubtreeFromTheLiveMenu(): void
    {
        self::assertFalse($this->service->toggle($this->admin, 2)->isEnabled());
        $labels = array_map(static fn (MenuItem $m) => $m->label(), (new MenuService($this->menus))->forRole(User::ROLE_CUSTOMER, '/'));
        self::assertSame(['Dashboard', 'Account'], $labels);

        self::assertTrue($this->service->toggle($this->admin, 2)->isEnabled());
        self::assertSame([AuditLog::MENU_DISABLE, AuditLog::MENU_ENABLE], $this->audit->actions());
    }

    public function testMoveSwapsWithTheNeighbourAndStopsAtTheEdges(): void
    {
        self::assertTrue($this->service->move($this->admin, 4, 'up'));
        $order = array_map(static fn (MenuItem $m) => $m->label(), MenuService::buildTree($this->menus->all(), 2));
        self::assertSame(['My Requests', 'New Request'], $order);

        self::assertFalse($this->service->move($this->admin, 4, 'up'), 'Already first');
        self::assertFalse($this->service->move($this->admin, 3, 'down'), 'Already last');
        self::assertSame([AuditLog::MENU_MOVE], $this->audit->actions());
    }

    public function testMoveWorksWhenSiblingsShareTheSameOrder(): void
    {
        $this->menus->setSortOrder(3, 10);
        $this->menus->setSortOrder(4, 10);

        self::assertTrue($this->service->move($this->admin, 4, 'up'));
        self::assertSame([10, 20], [$this->menus->findById(4)?->sortOrder(), $this->menus->findById(3)?->sortOrder()]);
    }

    public function testDeleteRefusesItemsWithChildren(): void
    {
        try {
            $this->service->delete($this->admin, 2);
            self::fail('Expected BusinessRuleException');
        } catch (BusinessRuleException $e) {
            self::assertSame(MenuManagerService::HAS_CHILDREN, $e->getMessage());
        }

        $this->service->delete($this->admin, 3);
        self::assertNull($this->menus->findById(3));
        self::assertSame('Deleted "New Request".', $this->audit->last()?->reason());
    }

    public function testOverviewListsEveryItemWithBlockedParents(): void
    {
        $this->menus->setActive(7, false);
        $overview = $this->service->overview();

        self::assertCount(7, $overview['options'], 'Disabled items and empty headings are still listed');
        self::assertSame([[2, 1], [3, 2]], array_map(
            static fn (array $o) => [$o['item']->id(), $o['level']],
            array_values(array_filter($overview['options'], static fn (array $o) => in_array($o['item']->id(), [2, 3], true)))
        ));
        sort($overview['blocked'][2]);
        self::assertSame([2, 3, 4], $overview['blocked'][2], 'Requests cannot go under itself or its children');
        self::assertSame([6], $overview['blocked'][6]);
    }
}
