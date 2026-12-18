<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Models\Category;
use App\Repositories\CategoryRepositoryInterface;

final class FakeCategoryRepository implements CategoryRepositoryInterface
{
    /** @var array<int, Category> */
    public array $categories = [];
    /** @var array<int, array{technicians: int, verified: int, requests: int}> test-controlled usage counts */
    public array $usage = [];
    private int $nextId = 100;

    /** @param Category[] $categories */
    public function __construct(array $categories = [])
    {
        if ($categories === []) {
            $categories = [new Category(1, 'Plumbing'), new Category(2, 'Electrical'), new Category(9, 'Retired', null, 'maintenance', false)];
        }
        foreach ($categories as $category) {
            $this->categories[(int) $category->id()] = $category;
        }
    }

    public function allActive(): array
    {
        return array_values(array_filter($this->categories, static fn (Category $c): bool => $c->isActive()));
    }

    public function findActive(int $id): ?Category
    {
        $category = $this->findById($id);
        return $category !== null && $category->isActive() ? $category : null;
    }

    public function allWithCounts(): array
    {
        return array_values(array_map(fn (Category $c): Category => $this->withCounts($c), $this->categories));
    }

    public function findById(int $id): ?Category
    {
        return isset($this->categories[$id]) ? $this->withCounts($this->categories[$id]) : null;
    }

    public function nameTaken(string $name, ?int $exceptId = null): bool
    {
        foreach ($this->categories as $category) {
            if (mb_strtolower($category->name()) === mb_strtolower(trim($name)) && $category->id() !== $exceptId) {
                return true;
            }
        }
        return false;
    }

    public function create(Category $category): Category
    {
        $id = $this->nextId++;
        return $this->categories[$id] = new Category($id, $category->name(), $category->description(), $category->icon(), $category->isActive());
    }

    public function update(int $id, string $name, ?string $description, string $icon): void
    {
        $this->categories[$id] = new Category($id, $name, $description, $icon, $this->categories[$id]->isActive());
    }

    public function setActive(int $id, bool $active): void
    {
        $c = $this->categories[$id];
        $this->categories[$id] = new Category($id, $c->name(), $c->description(), $c->icon(), $active);
    }

    public function delete(int $id): bool
    {
        if (!isset($this->categories[$id]) || $this->findById($id)?->isInUse()) {
            return false;
        }
        unset($this->categories[$id]);
        return true;
    }

    private function withCounts(Category $c): Category
    {
        $u = $this->usage[(int) $c->id()] ?? ['technicians' => 0, 'verified' => 0, 'requests' => 0];
        return new Category($c->id(), $c->name(), $c->description(), $c->icon(), $c->isActive(), $u['technicians'], $u['verified'], $u['requests']);
    }
}
