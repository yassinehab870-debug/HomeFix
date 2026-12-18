<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Category;

final class CategoryRepository extends Repository implements CategoryRepositoryInterface
{
    private const WITH_COUNTS = "
        SELECT c.*,
               (SELECT COUNT(*) FROM technician_profiles tp WHERE tp.category_id = c.id) AS technician_count,
               (SELECT COUNT(*) FROM technician_profiles tp JOIN users u ON u.id = tp.user_id
                 WHERE tp.category_id = c.id AND tp.is_verified = 1 AND u.status = 'active') AS verified_count,
               (SELECT COUNT(*) FROM service_requests r WHERE r.category_id = c.id) AS request_count
        FROM categories c";

    public function allActive(): array
    {
        return array_map(
            static fn (array $row): Category => Category::fromRow($row),
            $this->fetchAll('SELECT * FROM categories WHERE is_active = 1 ORDER BY name')
        );
    }

    public function findActive(int $id): ?Category
    {
        $row = $this->fetchOne('SELECT * FROM categories WHERE id = ? AND is_active = 1', [$id]);
        return $row === null ? null : Category::fromRow($row);
    }

    public function allWithCounts(): array
    {
        return array_map([Category::class, 'fromRow'], $this->fetchAll(self::WITH_COUNTS . ' ORDER BY c.name'));
    }

    public function findById(int $id): ?Category
    {
        $row = $this->fetchOne(self::WITH_COUNTS . ' WHERE c.id = ?', [$id]);
        return $row === null ? null : Category::fromRow($row);
    }

    public function nameTaken(string $name, ?int $exceptId = null): bool
    {
        return (int) $this->scalar(
            'SELECT COUNT(*) FROM categories WHERE LOWER(name) = LOWER(?) AND id <> ?',
            [trim($name), $exceptId ?? 0]
        ) > 0;
    }

    public function create(Category $category): Category
    {
        $this->execute(
            'INSERT INTO categories (name, description, icon, is_active) VALUES (?, ?, ?, ?)',
            [$category->name(), $category->description(), $category->icon(), (int) $category->isActive()]
        );
        return $this->findById((int) $this->pdo()->lastInsertId()) ?? $category;
    }

    public function update(int $id, string $name, ?string $description, string $icon): void
    {
        $this->execute('UPDATE categories SET name = ?, description = ?, icon = ? WHERE id = ?', [$name, $description, $icon, $id]);
    }

    public function setActive(int $id, bool $active): void
    {
        $this->execute('UPDATE categories SET is_active = ? WHERE id = ?', [(int) $active, $id]);
    }

    public function delete(int $id): bool
    {
        // The NOT EXISTS guards make the check and the delete one atomic statement.
        return $this->execute(
            'DELETE FROM categories
             WHERE id = ?
               AND NOT EXISTS (SELECT 1 FROM technician_profiles tp WHERE tp.category_id = ?)
               AND NOT EXISTS (SELECT 1 FROM service_requests r WHERE r.category_id = ?)',
            [$id, $id, $id]
        ) > 0;
    }
}
