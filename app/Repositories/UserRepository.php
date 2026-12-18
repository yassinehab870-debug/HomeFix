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
                [
                    $user->roleId(),
                    $user->fullName(),
                    $user->email(),
                    $user->phone(),
                    $user->passwordHash(),
                    $user->status(),
                ]
            );
            $id = (int) $this->pdo()->lastInsertId();

            if ($profile instanceof CustomerProfile) {
                $this->execute(
                    'INSERT INTO customer_profiles (user_id, address, district) VALUES (?, ?, ?)',
                    [$id, $profile->address(), $profile->district()]
                );
            } elseif ($profile instanceof TechnicianProfile) {
                $this->execute(
                    'INSERT INTO technician_profiles
                        (user_id, category_id, service_area, experience_years, bio, id_front_path, id_back_path, is_verified)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 0)',
                    [
                        $id,
                        $profile->categoryId(),
                        $profile->serviceArea(),
                        $profile->experienceYears(),
                        $profile->bio(),
                        $profile->idFrontPath(),
                        $profile->idBackPath(),
                    ]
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

    public function technicianDirectory(): array
    {
        $rows = $this->fetchAll(
            "SELECT u.*, tp.*, c.name AS category_name,
                    (SELECT COUNT(*) FROM offers o WHERE o.technician_id = u.id) AS offers_made
             FROM users u
             JOIN technician_profiles tp ON tp.user_id = u.id
             JOIN categories c ON c.id = tp.category_id
             WHERE u.role_id = ?
             ORDER BY (tp.is_verified = 0 AND u.status = 'active') DESC, u.full_name, u.id",
            [User::ROLE_TECHNICIAN]
        );

        return array_map(static fn (array $row): array => [
            'user'    => User::fromRow($row),
            'profile' => TechnicianProfile::fromRow($row),
            'offers'  => (int) $row['offers_made'],
        ], $rows);
    }

    public function customerDirectory(): array
    {
        $rows = $this->fetchAll(
            'SELECT u.*, cp.user_id AS profile_user_id, cp.address, cp.district,
                    (SELECT COUNT(*) FROM service_requests r WHERE r.customer_id = u.id) AS request_count
             FROM users u
             LEFT JOIN customer_profiles cp ON cp.user_id = u.id
             WHERE u.role_id = ?
             ORDER BY u.full_name, u.id',
            [User::ROLE_CUSTOMER]
        );

        return array_map(static fn (array $row): array => [
            'user'     => User::fromRow($row),
            'profile'  => $row['profile_user_id'] === null ? null : CustomerProfile::fromRow(['user_id' => $row['profile_user_id']] + $row),
            'requests' => (int) $row['request_count'],
        ], $rows);
    }

    public function admins(): array
    {
        return array_map(
            [User::class, 'fromRow'],
            $this->fetchAll('SELECT * FROM users WHERE role_id = ? ORDER BY created_at, id', [User::ROLE_ADMIN])
        );
    }

    public function setStatus(int $userId, string $status): void
    {
        $this->execute('UPDATE users SET status = ? WHERE id = ?', [$status, $userId]);
    }

    public function setVerified(int $technicianId, bool $verified, ?int $adminId): void
    {
        $this->execute(
            'UPDATE technician_profiles
             SET is_verified = ?, verified_by = ?, verified_at = IF(? = 1, NOW(), NULL)
             WHERE user_id = ?',
            [(int) $verified, $verified ? $adminId : null, (int) $verified, $technicianId]
        );
    }
}
