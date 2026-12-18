<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Csrf;
use App\Core\Session;
use App\Exceptions\AuthenticationException;
use App\Models\User;
use App\Repositories\LoginAttemptRepositoryInterface;
use App\Repositories\UserRepositoryInterface;
use App\Support\ClockInterface;

/**
 * Login, logout and "who is signed in" (FR-1.x).
 *
 * - One generic error for unknown email and wrong password, so accounts cannot be
 *   discovered (D11). The suspended message is shown only after the password verifies.
 * - Throttling (D8): 5 failures for an email + IP within 15 minutes lock that pair for 5 minutes.
 * - The session id is regenerated and the CSRF token rotated on login (session fixation).
 */
final class AuthService
{
    public const GENERIC_ERROR = 'Invalid email or password.';
    public const SUSPENDED_ERROR = 'Your account has been suspended. Please contact support.';
    public const MAX_ATTEMPTS = 5;
    public const WINDOW_SECONDS = 900;
    public const LOCKOUT_SECONDS = 300;

    private const SESSION_USER = 'auth_user_id';
    /** Any valid bcrypt hash: checked when the email is unknown so response time does not reveal it. */
    private const DUMMY_HASH = '$2y$10$gPk43ku.ywX57p0leUnbwu6xkICq/VoyPutcXh4TgjQqtfGKg/QVG';

    private ?User $current = null;
    private bool $resolved = false;

    public function __construct(
        private UserRepositoryInterface $users,
        private LoginAttemptRepositoryInterface $attempts,
        private Session $session,
        private Csrf $csrf,
        private ClockInterface $clock
    ) {
    }

    /** @throws AuthenticationException */
    public function attempt(string $role, string $email, string $password, string $ip): User
    {
        $email = mb_strtolower(trim($email));
        if ($email === '' || $password === '') {
            throw new AuthenticationException('Please fill in all fields.');
        }

        $this->ensureNotLocked($email, $ip);

        $user = $this->users->findByEmail($email, User::roleIdFromName($role));
        if ($user === null) {
            password_verify($password, self::DUMMY_HASH); // same cost as a real check, result ignored
        }

        if ($user === null || !$user->verifyPassword($password)) {
            $this->attempts->record($email, $ip, $this->clock->now());
            throw new AuthenticationException(self::GENERIC_ERROR);
        }

        $this->attempts->clear($email, $ip);

        if (!$user->isActive()) {
            throw new AuthenticationException(self::SUSPENDED_ERROR);
        }

        $this->login($user);

        return $user;
    }

    /** Seconds left on the lockout for this email + IP, 0 when not locked. */
    public function lockoutRemaining(string $email, string $ip): int
    {
        $now = $this->clock->now();
        $failures = $this->attempts->failuresSince(mb_strtolower(trim($email)), $ip, $now - self::WINDOW_SECONDS);
        if ($failures['count'] < self::MAX_ATTEMPTS || $failures['last'] === null) {
            return 0;
        }
        return max(0, self::LOCKOUT_SECONDS - ($now - $failures['last']));
    }

    public function login(User $user): void
    {
        $this->session->regenerate();
        $this->session->set(self::SESSION_USER, $user->id());
        $this->csrf->rotate();
        $this->current = $user;
        $this->resolved = true;
    }

    /** Full logout: session data and cookie destroyed (FR-1.5). */
    public function logout(): void
    {
        $this->session->destroy();
        $this->current = null;
        $this->resolved = true;
    }

    /** Sign the user out but keep the session, so a flash message can explain why. */
    public function forgetUser(): void
    {
        $this->session->forget(self::SESSION_USER);
        $this->session->regenerate();
        $this->current = null;
        $this->resolved = true;
    }

    /** The signed-in user, loaded fresh once per request (suspensions apply at once). */
    public function user(): ?User
    {
        if (!$this->resolved) {
            $id = $this->session->get(self::SESSION_USER);
            $this->current = is_int($id) || ctype_digit((string) $id) ? $this->users->findById((int) $id) : null;
            $this->resolved = true;
        }
        return $this->current;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    /** @throws AuthenticationException */
    private function ensureNotLocked(string $email, string $ip): void
    {
        $remaining = $this->lockoutRemaining($email, $ip);
        if ($remaining > 0) {
            $minutes = (int) ceil($remaining / 60);
            throw new AuthenticationException(sprintf(
                'Too many failed login attempts. Please try again in %d minute%s.',
                $minutes,
                $minutes === 1 ? '' : 's'
            ));
        }
    }
}
