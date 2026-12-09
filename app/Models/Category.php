<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Category extends Model
{
    public function __construct(
        private ?int $id,
        private string $name,
        private ?string $description = null,
        private string $icon = 'maintenance',
        private bool $active = true
    ) {
    }

    public static function fromRow(array $row): static
    {
        return new static(
            self::intOrNull($row, 'id'),
            (string) $row['name'],
            self::stringOrNull($row, 'description'),
            (string) ($row['icon'] ?? 'maintenance'),
            (bool) ($row['is_active'] ?? true)
        );
    }

    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'description' => $this->description,
            'icon'        => $this->icon,
            'is_active'   => $this->active,
        ];
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function description(): ?string
    {
        return $this->description;
    }

    public function icon(): string
    {
        return $this->icon;
    }

    public function isActive(): bool
    {
        return $this->active;
    }
}
