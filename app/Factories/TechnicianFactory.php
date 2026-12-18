<?php

declare(strict_types=1);

namespace App\Factories;

use App\Models\TechnicianProfile;
use App\Models\User;
use App\Models\UserProfile;

/** Factory Method pattern: concrete creator for technician accounts. */
final class TechnicianFactory extends UserFactory
{
    public function roleId(): int
    {
        return User::ROLE_TECHNICIAN;
    }

    /** @param array<string, mixed> $data */
    protected function createProfile(array $data): UserProfile
    {
        return new TechnicianProfile(
            0,
            (int) ($data['category_id'] ?? 0),
            null,
            self::text($data, 'service_area'),
            (int) ($data['experience_years'] ?? 0),
            self::text($data, 'bio'),
            false,
            null,
            0,
            0,
            null,
            self::text($data, 'id_front_path'),
            self::text($data, 'id_back_path')
        );
    }
}
