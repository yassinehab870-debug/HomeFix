<?php

declare(strict_types=1);

namespace App\Factories;

use App\Models\User;
use App\Models\UserProfile;

/** Factory Method pattern: concrete creator for administrator accounts (no profile, no phone; D12). */
final class AdminFactory extends UserFactory
{
    public function roleId(): int
    {
        return User::ROLE_ADMIN;
    }

    /** @param array<string, mixed> $data */
    protected function createProfile(array $data): ?UserProfile
    {
        return null;
    }

    /** @param array<string, mixed> $data */
    protected function phone(array $data): ?string
    {
        return null;
    }
}
