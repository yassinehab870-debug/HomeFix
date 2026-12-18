<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Models\CustomerProfile;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Repositories\UserRepositoryInterface;

final class InMemoryUserRepository implements UserRepositoryInterface
{
    /** @var array<int, User> */
    public array $users = [];
    /** @var array<int, CustomerProfile> */
    public array $customers = [];
    /** @var array<int, TechnicianProfile> */
    public array $technicians = [];
    private int $nextId = 1;

    public function add(User $user): User
    {
        $user = $user->withId($this->nextId++);
        $this->users[(int) $user->id()] = $user;
        return $user;
    }

    public function findById(int $id): ?User
    {
        return $this->users[$id] ?? null;
    }

    public function findByEmail(string $email, int $roleId): ?User
    {
        foreach ($this->users as $user) {
            if ($user->email() === mb_strtolower(trim($email)) && $user->roleId() === $roleId) {
                return $user;
            }
        }
        return null;
    }

    public function emailTaken(string $email, ?int $exceptUserId = null): bool
    {
        foreach ($this->users as $user) {
            if ($user->email() === mb_strtolower(trim($email)) && $user->id() !== $exceptUserId) {
                return true;
            }
        }
        return false;
    }

    public function phoneTaken(string $phone, int $roleId, ?int $exceptUserId = null): bool
    {
        foreach ($this->users as $user) {
            if ($user->phone() === $phone && $user->roleId() === $roleId && $user->id() !== $exceptUserId) {
                return true;
            }
        }
        return false;
    }

    public function create(User $user, CustomerProfile|TechnicianProfile|null $profile = null): User
    {
        $user = $this->add($user);
        $id = (int) $user->id();
        if ($profile instanceof CustomerProfile) {
            $this->customers[$id] = new CustomerProfile($id, $profile->address(), $profile->district());
        } elseif ($profile instanceof TechnicianProfile) {
            $this->technicians[$id] = new TechnicianProfile(
                $id,
                $profile->categoryId(),
                null,
                $profile->serviceArea(),
                $profile->experienceYears(),
                $profile->bio(),
                false,
                null,
                0,
                0,
                null,
                $profile->idFrontPath(),
                $profile->idBackPath()
            );
        }
        return $user;
    }

    /** Test helper: add a technician with the profile exactly as given (verification included). */
    public function addTechnician(User $user, TechnicianProfile $profile): User
    {
        $user = $this->add($user);
        $id = (int) $user->id();
        $this->technicians[$id] = new TechnicianProfile(
            $id,
            $profile->categoryId(),
            $profile->categoryName(),
            $profile->serviceArea(),
            $profile->experienceYears(),
            $profile->bio(),
            $profile->isVerified(),
            $profile->ratingAvg(),
            $profile->ratingCount(),
            $profile->completedJobs(),
            $profile->verifiedAt(),
            $profile->idFrontPath(),
            $profile->idBackPath()
        );
        return $user;
    }

    public function customerProfile(int $userId): ?CustomerProfile
    {
        return $this->customers[$userId] ?? null;
    }

    public function technicianProfile(int $userId): ?TechnicianProfile
    {
        return $this->technicians[$userId] ?? null;
    }

    public function updateAccount(int $userId, string $fullName, ?string $phone): void
    {
        $u = $this->users[$userId];
        $this->users[$userId] = new User($userId, $u->roleId(), $fullName, $u->email(), $phone, $u->passwordHash(), $u->status());
    }

    public function updateCustomerProfile(int $userId, string $address, ?string $district): void
    {
        $this->customers[$userId] = new CustomerProfile($userId, $address, $district);
    }

    public function updateTechnicianProfile(int $userId, ?string $serviceArea, int $experienceYears, ?string $bio): void
    {
        $t = $this->technicians[$userId];
        $this->technicians[$userId] = new TechnicianProfile(
            $userId,
            $t->categoryId(),
            $t->categoryName(),
            $serviceArea,
            $experienceYears,
            $bio,
            $t->isVerified(),
            $t->ratingAvg(),
            $t->ratingCount(),
            $t->completedJobs(),
            $t->verifiedAt(),
            $t->idFrontPath(),
            $t->idBackPath()
        );
    }

    public function updatePassword(int $userId, string $passwordHash): void
    {
        $u = $this->users[$userId];
        $this->users[$userId] = new User($userId, $u->roleId(), $u->fullName(), $u->email(), $u->phone(), $passwordHash, $u->status());
    }

    /** @var array<int, ?int> technician id => admin who verified (null after revoke) */
    public array $verifiedBy = [];

    public function technicianDirectory(): array
    {
        $out = [];
        foreach ($this->technicians as $id => $profile) {
            $out[] = ['user' => $this->users[$id], 'profile' => $profile, 'offers' => 0];
        }
        return $out;
    }

    public function customerDirectory(): array
    {
        $out = [];
        foreach ($this->users as $id => $user) {
            if ($user->roleId() === User::ROLE_CUSTOMER) {
                $out[] = ['user' => $user, 'profile' => $this->customers[$id] ?? null, 'requests' => 0];
            }
        }
        return $out;
    }

    public function admins(): array
    {
        return array_values(array_filter($this->users, static fn (User $u): bool => $u->roleId() === User::ROLE_ADMIN));
    }

    public function setStatus(int $userId, string $status): void
    {
        $u = $this->users[$userId];
        $this->users[$userId] = new User($userId, $u->roleId(), $u->fullName(), $u->email(), $u->phone(), $u->passwordHash(), $status);
    }

    public function setVerified(int $technicianId, bool $verified, ?int $adminId): void
    {
        $t = $this->technicians[$technicianId];
        $this->technicians[$technicianId] = new TechnicianProfile(
            $technicianId,
            $t->categoryId(),
            $t->categoryName(),
            $t->serviceArea(),
            $t->experienceYears(),
            $t->bio(),
            $verified,
            $t->ratingAvg(),
            $t->ratingCount(),
            $t->completedJobs(),
            $verified ? '2026-12-10 10:00:00' : null,
            $t->idFrontPath(),
            $t->idBackPath()
        );
        $this->verifiedBy[$technicianId] = $verified ? $adminId : null;
    }
}
