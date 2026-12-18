<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Category;

interface CategoryRepositoryInterface
{
    /** @return Category[] active categories ordered by name */
    public function allActive(): array;

    public function findActive(int $id): ?Category;

    /** @return Category[] FR-4.4: every category, active or not, with supply and request counts */
    public function allWithCounts(): array;

    /** Any category, active or not, with its counts. */
    public function findById(int $id): ?Category;

    /** Case-insensitive, so "plumbing" clashes with "Plumbing". */
    public function nameTaken(string $name, ?int $exceptId = null): bool;

    public function create(Category $category): Category;

    public function update(int $id, string $name, ?string $description, string $icon): void;

    public function setActive(int $id, bool $active): void;

    /** Deletes only an unused category; false when a technician or request still refers to it. */
    public function delete(int $id): bool;
}
