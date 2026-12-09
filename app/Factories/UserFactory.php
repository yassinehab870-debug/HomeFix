<?php

declare(strict_types=1);

namespace App\Factories;

use App\Models\CustomerProfile;
use App\Models\TechnicianProfile;
use App\Models\User;
use InvalidArgumentException;

/**
 * Factory pattern: builds a new account of the requested role, with its profile, from
 * validated form data. Normalises email and phone and hashes the password in one place,
 * so every registration path (customer, technician, admin) produces consistent records.
 */
final class UserFactory
{
    /**
     * @param array<string, mixed> $data validated input
     * @return array{0: User, 1: CustomerProfile|TechnicianProfile|null}
     */
    public function make(string $role, array $data): array
    {
        $roleId = User::roleIdFromName($role);
        $user = new User(
            null,
            $roleId,
            trim((string) $data['full_name']),
            mb_strtolower(trim((string) $data['email'])),
            $roleId === User::ROLE_ADMIN ? null : trim((string) ($data['phone'] ?? '')),
            password_hash((string) $data['password'], PASSWORD_DEFAULT)
        );

        $profile = match ($roleId) {
            User::ROLE_CUSTOMER => new CustomerProfile(0, trim((string) ($data['address'] ?? '')), self::nullable($data['district'] ?? null)),
            User::ROLE_TECHNICIAN => new TechnicianProfile(
                0,
                (int) ($data['category_id'] ?? 0),
                null,
                self::nullable($data['service_area'] ?? null),
                (int) ($data['experience_years'] ?? 0),
                self::nullable($data['bio'] ?? null)
            ),
            User::ROLE_ADMIN => null,
            default => throw new InvalidArgumentException("Unsupported role '{$role}'."),
        };

        return [$user, $profile];
    }

    private static function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }
}
