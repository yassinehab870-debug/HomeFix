<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Factory Method pattern: the "product" interface. Every role-specific profile that a
 * UserFactory creates implements it (CustomerProfile, TechnicianProfile).
 */
interface UserProfile
{
    public function userId(): int;
}
