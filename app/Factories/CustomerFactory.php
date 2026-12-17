<?php

declare(strict_types=1);

namespace App\Factories;

use App\Models\CustomerProfile;
use App\Models\User;
use App\Models\UserProfile;

/** Factory Method pattern: concrete creator for customer accounts. */
final class CustomerFactory extends UserFactory
{
    public function roleId(): int
    {
        return User::ROLE_CUSTOMER;
    }

    /** @param array<string, mixed> $data */
    protected function createProfile(array $data): UserProfile
    {
        return new CustomerProfile(0, trim((string) ($data['address'] ?? '')), self::text($data, 'district'));
    }
}
