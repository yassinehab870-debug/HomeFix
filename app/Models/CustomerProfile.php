<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class CustomerProfile extends Model implements UserProfile
{
    public function __construct(private int $userId, private string $address, private ?string $district = null)
    {
    }

    public static function fromRow(array $row): static
    {
        return new static((int) $row['user_id'], (string) ($row['address'] ?? ''), self::stringOrNull($row, 'district'));
    }

    public function toArray(): array
    {
        return ['user_id' => $this->userId, 'address' => $this->address, 'district' => $this->district];
    }

    public function userId(): int
    {
        return $this->userId;
    }

    public function address(): string
    {
        return $this->address;
    }

    public function district(): ?string
    {
        return $this->district;
    }
}
