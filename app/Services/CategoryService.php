<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessRuleException;
use App\Core\HttpException;
use App\Core\Validator;
use App\Events\AdminActionPerformed;
use App\Events\EventDispatcher;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\User;
use App\Repositories\CategoryRepositoryInterface;

/**
 * FR-4.4 service categories: create, list with technician supply, rename / edit,
 * enable / disable, and delete while unused. Every change dispatches an AdminActionPerformed event (audited).
 */
final class CategoryService
{
    public const NAME_TAKEN = 'A category with this name already exists.';
    private const NAME_PATTERN = "~^[\\p{L}\\p{N}][\\p{L}\\p{N} &/,.'-]*$~u";
    public const NAME_FORMAT = 'Category name may contain letters, numbers, spaces and & / , . \' - only.';

    public function __construct(private CategoryRepositoryInterface $categories, private EventDispatcher $events)
    {
    }

    /** @return Category[] */
    public function all(): array
    {
        return $this->categories->allWithCounts();
    }

    /** @param array<string, mixed> $input name, description, icon */
    public function create(User $admin, array $input): Category
    {
        $this->validate($input);
        $category = $this->categories->create(new Category(
            null,
            self::cleanName((string) $input['name']),
            self::nullable($input['description'] ?? null),
            (string) ($input['icon'] ?? 'maintenance') ?: 'maintenance'
        ));
        $this->events->dispatch(new AdminActionPerformed(
            $admin,
            AuditLog::CATEGORY_CREATE,
            AuditLog::TARGET_CATEGORY,
            $category->id()
        ));

        return $category;
    }

    /** @param array<string, mixed> $input name, description, icon */
    public function update(User $admin, int $id, array $input): Category
    {
        $old = $this->find($id);
        $this->validate($input, $id);
        $name = self::cleanName((string) $input['name']);

        $this->categories->update($id, $name, self::nullable($input['description'] ?? null), (string) ($input['icon'] ?? $old->icon()) ?: $old->icon());
        $this->events->dispatch(new AdminActionPerformed(
            $admin,
            AuditLog::CATEGORY_UPDATE,
            AuditLog::TARGET_CATEGORY,
            $id,
            $old->name() !== $name ? sprintf('Renamed from "%s".', $old->name()) : null
        ));

        return $this->find($id);
    }

    /** Enable a disabled category or disable an active one. Returns the new state. */
    public function toggle(User $admin, int $id): Category
    {
        $category = $this->find($id);
        $active = !$category->isActive();
        $this->categories->setActive($id, $active);
        $this->events->dispatch(new AdminActionPerformed(
            $admin,
            $active ? AuditLog::CATEGORY_ENABLE : AuditLog::CATEGORY_DISABLE,
            AuditLog::TARGET_CATEGORY,
            $id
        ));

        return $this->find($id);
    }

    /** Only an unused category can be deleted; otherwise it should be disabled. */
    public function delete(User $admin, int $id): Category
    {
        $category = $this->find($id);
        if ($category->isInUse() || !$this->categories->delete($id)) {
            throw new BusinessRuleException(sprintf(
                '"%s" is used by %d technician(s) and %d request(s), so it cannot be deleted. Disable it instead to hide it from new requests.',
                $category->name(),
                $category->technicianCount(),
                $category->requestCount()
            ));
        }
        $this->events->dispatch(new AdminActionPerformed($admin, AuditLog::CATEGORY_DELETE, AuditLog::TARGET_CATEGORY, $id, sprintf('Deleted "%s".', $category->name())));

        return $category;
    }

    private function find(int $id): Category
    {
        return $this->categories->findById($id) ?? throw new HttpException(404);
    }

    /** @param array<string, mixed> $input */
    private function validate(array $input, ?int $exceptId = null): void
    {
        Validator::make($input, [
            'name' => [
                'required',
                'max_length:100',
                static fn ($value): ?string => preg_match(self::NAME_PATTERN, self::cleanName((string) $value)) === 1
                    ? null : self::NAME_FORMAT,
                fn ($value): ?string => $this->categories->nameTaken(self::cleanName((string) $value), $exceptId)
                    ? self::NAME_TAKEN : null,
            ],
            'description' => 'nullable|max_length:255',
            'icon'        => 'nullable|in:' . implode(',', array_keys(Category::ICONS)),
        ], [
            'name' => 'Category name',
            'icon' => 'Icon',
        ])->throwIfFailed();
    }

    /** Trims and collapses inner whitespace: "  Pool   Care " → "Pool Care". */
    private static function cleanName(string $name): string
    {
        return (string) preg_replace('/\s+/u', ' ', trim($name));
    }

    private static function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }
}
