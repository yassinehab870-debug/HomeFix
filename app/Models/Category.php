<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Category extends Model
{
    /** Icon keys the landing page and admin forms understand, with a label for the picker. */
    public const ICONS = [
        'plumbing'    => 'Plumbing (water drop)',
        'electrical'  => 'Electrical (bolt)',
        'hvac'        => 'HVAC (snowflake)',
        'carpentry'   => 'Carpentry (hammer)',
        'painting'    => 'Painting (brush)',
        'appliance'   => 'Appliance (machine)',
        'maintenance' => 'General (wrench)',
        'locksmith'   => 'Locksmith (key)',
    ];

    public function __construct(
        private ?int $id,
        private string $name,
        private ?string $description = null,
        private string $icon = 'maintenance',
        private bool $active = true,
        private int $technicianCount = 0,
        private int $verifiedCount = 0,
        private int $requestCount = 0
    ) {
    }

    public static function fromRow(array $row): static
    {
        return new static(
            self::intOrNull($row, 'id'),
            (string) $row['name'],
            self::stringOrNull($row, 'description'),
            (string) ($row['icon'] ?? 'maintenance'),
            (bool) ($row['is_active'] ?? true),
            (int) ($row['technician_count'] ?? 0),
            (int) ($row['verified_count'] ?? 0),
            (int) ($row['request_count'] ?? 0)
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

    /** Registered technicians in this trade (FR-4.4 supply coverage). */
    public function technicianCount(): int
    {
        return $this->technicianCount;
    }

    public function verifiedCount(): int
    {
        return $this->verifiedCount;
    }

    public function requestCount(): int
    {
        return $this->requestCount;
    }

    /** A category can be deleted only while no technician or request refers to it. */
    public function isInUse(): bool
    {
        return $this->technicianCount > 0 || $this->requestCount > 0;
    }
}
