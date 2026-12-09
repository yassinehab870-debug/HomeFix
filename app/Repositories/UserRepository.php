<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\CustomerProfile;
use App\Models\TechnicianProfile;
use App\Models\User;

final class UserRepository extends Repository implements UserRepositoryInterface
{
    public function findById(int $id): ?User
    {
        $row = $this->fetchOne('SELECT * FROM users WHERE id = ?', [$id]);
        return $row === null ? null : User::fromRow($row);
    }

    public function findByEmail(string $email, int $roleId): ?User
    {
        $row = $this->fetchOne('SELECT * FROM users WHERE email = ? AND role_id = ?', [mb_strtolower(trim($email)), $roleId]);
        return $row === null ? null : User::fromRow($row);
    }

    public function emailTaken(string $email, ?int $exceptUserId = null): bool
    {
        return (int) $this->scalar(
            'SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?',
            [mb_strtolower(trim($email)), $exceptUserId ?? 0]
        ) > 0;
    }

    public function phoneTaken(string $phone, int $roleId, ?int $exceptUserId = null): bool
    {
        return (int) $this->scalar(
            'SELECT COUNT(*) FROM users WHERE phone = ? AND role_id = ? AND id <> ?',
            [$phone, $roleId, $exceptUserId ?? 0]
        ) > 0;
    }

    public function create(User $user, CustomerProfile|TechnicianProfile|null $profile = null): User
    {
        return $this->db->transaction(function () use ($user, $profile): User {
            $this->execute(
                'INSERT INTO users (role_id, full_name, email, phone, password, status) VALUES (?, ?, ?, ?, ?, ?)',
                [$user->roleId(), $user->fullName(), $user->email(), $user->phone(), $user->passwordHash(), $user->status()]
            );
            $id = (int) $this->pdo()->lastInsertId();

            if ($profile instanceof CustomerProfile) {
                $this->execute(
                    'INSERT INTO customer_profiles (user_id, address, district) VALUES (?, ?, ?)',
                    [$id, $profile->address(), $profile->district()]
                );
            } elseif ($profile instanceof TechnicianProfile) {
                $this->execute(
                    'INSERT INTO technician_profiles (user_id, category_id, service_area, experience_years, bio, is_verified)
                     VALUES (?, ?, ?, ?, ?, 0)',
                    [$id, $profile->categoryId(), $profile->serviceArea(), $profile->experienceYears(), $profile->bio()]
                );
            }

            return $user->withId($id);
        });
    }

    public function customerProfile(int $userId): ?CustomerProfile
    {
        $row = $this->fetchOne('SELECT * FROM customer_profiles WHERE user_id = ?', [$userId]);
        return $row === null ? null : CustomerProfile::fromRow($row);
    }

    public function technicianProfile(int $userId): ?TechnicianProfile
    {
        $row = $this->fetchOne(
            'SELECT tp.*, c.name AS category_name
             FROM technician_profiles tp JOIN categories c ON c.id = tp.category_id
             WHERE tp.user_id = ?',
            [$userId]
        );
        return $row === null ? null : TechnicianProfile::fromRow($row);
    }

    public function updateAccount(int $userId, string $fullName, ?string $phone): void
    {
        $this->execute('UPDATE users SET full_name = ?, phone = ? WHERE id = ?', [$fullName, $phone, $userId]);
    }

    public function updateCustomerProfile(int $userId, string $address, ?string $district): void
    {
        $this->execute(
            'INSERT INTO customer_profiles (user_id, address, district) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE address = VALUES(address), district = VALUES(district)',
            [$userId, $address, $district]
        );
    }

    public function updateTechnicianProfile(int $userId, ?string $serviceArea, int $experienceYears, ?string $bio): void
    {
        $this->execute(
            'UPDATE technician_profiles SET service_area = ?, experience_years = ?, bio = ? WHERE user_id = ?',
            [$serviceArea, $experienceYears, $bio, $userId]
        );
    }

    public function updatePassword(int $userId, string $passwordHash): void
    {
        $this->execute('UPDATE users SET password = ? WHERE id = ?', [$passwordHash, $userId]);
    }
}
