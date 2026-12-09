<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use InvalidArgumentException;

/**
 * An account of any role (customer, technician, admin). Role-specific data lives in
 * CustomerProfile / TechnicianProfile.
 */
final class User extends Model
{
    public const ROLE_CUSTOMER = 1;
    public const ROLE_TECHNICIAN = 2;
    public const ROLE_ADMIN = 3;

    public const ROLES = [
        self::ROLE_CUSTOMER   => 'customer',
        self::ROLE_TECHNICIAN => 'technician',
        self::ROLE_ADMIN      => 'admin',
    ];

    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';

    public function __construct(
        private ?int $id,
        private int $roleId,
        private string $fullName,
        private string $email,
        private ?string $phone,
        private string $passwordHash,
        private string $status = self::STATUS_ACTIVE,
        private ?string $createdAt = null
    ) {
        if (!isset(self::ROLES[$roleId])) {
            throw new InvalidArgumentException("Unknown role id {$roleId}.");
        }
    }

    public static function roleIdFromName(string $role): int
    {
        $id = array_search($role, self::ROLES, true);
        if ($id === false) {
            throw new InvalidArgumentException("Unknown role '{$role}'.");
        }
        return $id;
    }

    public static function fromRow(array $row): static
    {
        return new static(
            self::intOrNull($row, 'id'),
            (int) $row['role_id'],
            (string) $row['full_name'],
            (string) $row['email'],
            self::stringOrNull($row, 'phone'),
            (string) $row['password'],
            (string) ($row['status'] ?? self::STATUS_ACTIVE),
            self::stringOrNull($row, 'created_at')
        );
    }

    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'role_id'    => $this->roleId,
            'role'       => $this->role(),
            'full_name'  => $this->fullName,
            'email'      => $this->email,
            'phone'      => $this->phone,
            'status'     => $this->status,
            'created_at' => $this->createdAt,
        ];
    }

    public function withId(int $id): self
    {
        $copy = clone $this;
        $copy->id = $id;
        return $copy;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function roleId(): int
    {
        return $this->roleId;
    }

    public function role(): string
    {
        return self::ROLES[$this->roleId];
    }

    public function hasRole(string $role): bool
    {
        return $this->role() === $role;
    }

    public function fullName(): string
    {
        return $this->fullName;
    }

    public function firstName(): string
    {
        return explode(' ', trim($this->fullName))[0];
    }

    public function initial(): string
    {
        return mb_strtoupper(mb_substr($this->fullName, 0, 1));
    }

    public function email(): string
    {
        return $this->email;
    }

    public function phone(): ?string
    {
        return $this->phone;
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function createdAt(): ?string
    {
        return $this->createdAt;
    }

    public function verifyPassword(string $plain): bool
    {
        return password_verify($plain, $this->passwordHash);
    }

    /** Dashboard route for this user's role. */
    public function homePath(): string
    {
        return '/' . $this->role() . '/dashboard';
    }
}
