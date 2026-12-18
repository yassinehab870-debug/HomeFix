<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\CustomerProfile;
use App\Models\TechnicianProfile;
use App\Models\User;

interface UserRepositoryInterface
{
    public function findById(int $id): ?User;

    public function findByEmail(string $email, int $roleId): ?User;

    /** True when any account, of any role, uses this email. */
    public function emailTaken(string $email, ?int $exceptUserId = null): bool;

    /** True when another account of the same role uses this phone (D12). */
    public function phoneTaken(string $phone, int $roleId, ?int $exceptUserId = null): bool;

    /** Inserts the user and its profile (if any) in one transaction; returns the user with its id. */
    public function create(User $user, CustomerProfile|TechnicianProfile|null $profile = null): User;

    public function customerProfile(int $userId): ?CustomerProfile;

    public function technicianProfile(int $userId): ?TechnicianProfile;

    public function updateAccount(int $userId, string $fullName, ?string $phone): void;

    public function updateCustomerProfile(int $userId, string $address, ?string $district): void;

    public function updateTechnicianProfile(
        int $userId,
        ?string $serviceArea,
        int $experienceYears,
        ?string $bio
    ): void;

    public function updatePassword(int $userId, string $passwordHash): void;

    /**
     * FR-4.2 admin list: every technician with profile, specialty name and offers sent.
     * Technicians waiting for verification come first.
     *
     * @return array<int, array{user: User, profile: TechnicianProfile, offers: int}>
     */
    public function technicianDirectory(): array;

    /**
     * FR-4.3 admin list: every customer with address and number of requests posted.
     *
     * @return array<int, array{user: User, profile: ?CustomerProfile, requests: int}>
     */
    public function customerDirectory(): array;

    /** @return User[] administrator accounts, oldest first */
    public function admins(): array;

    /** FR-4.3: active or suspended. */
    public function setStatus(int $userId, string $status): void;

    /** FR-4.2: records who verified the technician and when (cleared on revoke). */
    public function setVerified(int $technicianId, bool $verified, ?int $adminId): void;
}
