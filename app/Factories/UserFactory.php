<?php

declare(strict_types=1);

namespace App\Factories;

use App\Models\User;
use App\Models\UserProfile;
use App\Support\Text;

/**
 * Factory Method pattern (lecture 6): the "creator".
 *
 * make() holds the steps that are the same for every role: trim the name, lower-case the
 * e-mail and hash the password. It does not use `new` for the profile. It calls the factory
 * method createProfile(), and each subclass decides which profile to build:
 *
 *   CustomerFactory   -> CustomerProfile
 *   TechnicianFactory -> TechnicianProfile
 *   AdminFactory      -> no profile
 *
 * A new role needs a new subclass only; make() and its callers do not change
 * (open for extension, closed for modification).
 */
abstract class UserFactory
{
    /**
     * @param array<string, mixed> $data validated input
     * @return array{0: User, 1: UserProfile|null}
     */
    public function make(array $data): array
    {
        $user = new User(
            null,
            $this->roleId(),
            trim((string) $data['full_name']),
            mb_strtolower(trim((string) $data['email'])),
            $this->phone($data),
            password_hash((string) $data['password'], PASSWORD_DEFAULT)
        );

        return [$user, $this->createProfile($data)];
    }

    /** The role this creator builds (User::ROLE_*). */
    abstract public function roleId(): int;

    /**
     * The factory method: each subclass returns its own product.
     *
     * @param array<string, mixed> $data
     */
    abstract protected function createProfile(array $data): ?UserProfile;

    /**
     * Customers and technicians give a mobile number. AdminFactory overrides this.
     *
     * @param array<string, mixed> $data
     */
    protected function phone(array $data): ?string
    {
        return trim((string) ($data['phone'] ?? ''));
    }

    /** @param array<string, mixed> $data */
    protected static function text(array $data, string $key): ?string
    {
        return Text::nullable($data[$key] ?? null);
    }
}
