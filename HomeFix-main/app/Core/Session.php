<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Session wrapper: secure cookie start, flash messages, old input and validation errors.
 *
 * Works on $_SESSION, so unit tests can use it without starting a real PHP session.
 */
final class Session
{
    private const FLASH_KEY = '_flash';
    private const FLASH_NEXT = '_flash_next';

    /** @param array{name?: string, lifetime?: int, samesite?: string} $options */
    public static function start(array $options, bool $secure): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name($options['name'] ?? 'HOMEFIXSESSID');
        session_set_cookie_params([
            'lifetime' => $options['lifetime'] ?? 0,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => $options['samesite'] ?? 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_start();
    }

    /**
     * Move last request's "next" flash data into the readable bag. Call once per request.
     */
    public function ageFlashData(): void
    {
        $_SESSION[self::FLASH_KEY] = $_SESSION[self::FLASH_NEXT] ?? [];
        $_SESSION[self::FLASH_NEXT] = [];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Store a value that is readable on the next request only. */
    public function flash(string $key, mixed $value): void
    {
        $_SESSION[self::FLASH_NEXT][$key] = $value;
    }

    /** Read flash data set by the previous request. */
    public function getFlash(string $key, mixed $default = null): mixed
    {
        return $_SESSION[self::FLASH_KEY][$key] ?? $default;
    }

    /** Store flash data readable in the current request (used when rendering without redirect). */
    public function flashNow(string $key, mixed $value): void
    {
        $_SESSION[self::FLASH_KEY][$key] = $value;
    }

    /** Prevent session fixation: new ID, old session data kept. */
    public function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /** Destroy all session data and expire the session cookie (FR-1.5). */
    public function destroy(): void
    {
        $_SESSION = [];
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        if (ini_get('session.use_cookies') && !headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
    }
}
