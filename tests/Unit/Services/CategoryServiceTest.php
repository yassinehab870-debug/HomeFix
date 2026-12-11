<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Core\BusinessRuleException;
use App\Core\HttpException;
use App\Core\ValidationException;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\CategoryService;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeCategoryRepository;
use Tests\Fakes\InMemoryAuditLogRepository;
use Tests\Fakes\TestEvents;

/** FR-4.4 categories CRUD. */
final class CategoryServiceTest extends TestCase
{
    private FakeCategoryRepository $categories;
    private InMemoryAuditLogRepository $audit;
    private CategoryService $service;
    private User $admin;

    protected function setUp(): void
    {
        $this->categories = new FakeCategoryRepository();
        $this->audit = new InMemoryAuditLogRepository();
        $this->service = new CategoryService($this->categories, TestEvents::dispatcher(null, $this->audit));
        $this->admin = new User(1, User::ROLE_ADMIN, 'HomeFix Admin', 'admin@homefix.com', null, 'x');
    }

    /** @param array<string, mixed> $input  @return array<string, string> */
    private function errors(array $input, ?int $id = null): array
    {
        try {
            $id === null ? $this->service->create($this->admin, $input) : $this->service->update($this->admin, $id, $input);
        } catch (ValidationException $e) {
            return $e->errors();
        }
        self::fail('Expected ValidationException');
    }

    public function testCreateCleansTheNameAndAudits(): void
    {
        $category = $this->service->create($this->admin, ['name' => '  Pest   Control ', 'description' => ' Insects ', 'icon' => 'maintenance']);

        self::assertSame('Pest Control', $category->name());
        self::assertSame('Insects', $category->description());
        self::assertTrue($category->isActive());
        self::assertSame([AuditLog::CATEGORY_CREATE], $this->audit->actions());
        self::assertSame($category->id(), $this->audit->last()?->targetId());
    }

    public function testValidationRules(): void
    {
        self::assertArrayHasKey('name', $this->errors(['name' => '']));
        self::assertSame(CategoryService::NAME_TAKEN, $this->errors(['name' => 'PLUMBING'])['name'], 'Case-insensitive uniqueness');
        self::assertSame(CategoryService::NAME_FORMAT, $this->errors(['name' => '<script>'])['name']);
        self::assertArrayHasKey('name', $this->errors(['name' => str_repeat('a', 101)]));
        self::assertArrayHasKey('description', $this->errors(['name' => 'Glass', 'description' => str_repeat('d', 256)]));
        self::assertArrayHasKey('icon', $this->errors(['name' => 'Glass', 'icon' => 'rocket']));
        self::assertSame([], $this->audit->entries);
    }

    public function testRenameKeepsItsOwnNameAndRecordsTheOldOne(): void
    {
        $same = $this->service->update($this->admin, 1, ['name' => 'Plumbing', 'icon' => 'plumbing']);
        self::assertSame('Plumbing', $same->name(), 'Saving without renaming is not a duplicate');
        self::assertNull($this->audit->last()?->reason());

        $renamed = $this->service->update($this->admin, 1, ['name' => 'Plumbing & Drains', 'icon' => 'plumbing']);
        self::assertSame('Plumbing & Drains', $renamed->name());
        self::assertSame('Renamed from "Plumbing".', $this->audit->last()?->reason());
        self::assertSame(CategoryService::NAME_TAKEN, $this->errors(['name' => 'electrical'], 1)['name']);
    }

    public function testToggleFlipsVisibility(): void
    {
        self::assertFalse($this->service->toggle($this->admin, 2)->isActive());
        self::assertNull($this->categories->findActive(2), 'Disabled categories leave the request form');
        self::assertTrue($this->service->toggle($this->admin, 2)->isActive());
        self::assertSame([AuditLog::CATEGORY_DISABLE, AuditLog::CATEGORY_ENABLE], $this->audit->actions());
    }

    public function testDeleteOnlyWhenUnused(): void
    {
        $this->categories->usage[1] = ['technicians' => 3, 'verified' => 2, 'requests' => 7];

        try {
            $this->service->delete($this->admin, 1);
            self::fail('Expected BusinessRuleException');
        } catch (BusinessRuleException $e) {
            self::assertStringContainsString('3 technician(s) and 7 request(s)', $e->getMessage());
        }
        self::assertNotNull($this->categories->findById(1));

        $this->service->delete($this->admin, 2);
        self::assertNull($this->categories->findById(2));
        self::assertSame([AuditLog::CATEGORY_DELETE], $this->audit->actions());
        self::assertSame('Deleted "Electrical".', $this->audit->last()?->reason());
    }

    public function testUnknownCategoryIs404(): void
    {
        $this->expectException(HttpException::class);
        $this->service->toggle($this->admin, 12345);
    }

    public function testListIncludesDisabledCategoriesWithCounts(): void
    {
        $this->categories->usage[1] = ['technicians' => 4, 'verified' => 3, 'requests' => 2];
        $all = $this->service->all();

        self::assertCount(3, $all, 'Admin sees active and disabled categories');
        self::assertSame(4, $all[0]->technicianCount());
        self::assertSame(3, $all[0]->verifiedCount());
        self::assertTrue($all[0]->isInUse());
    }
}
