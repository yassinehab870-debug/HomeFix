<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Synchroniser-token CSRF protection (NFR-1.2). Field name kept from Phase 1: _csrf_token.
 */
final class Csrf
{
    public const FIELD = '_csrf_token';
    private const SESSION_KEY = '_csrf_token';

    public function __construct(private Session $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get(self::SESSION_KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::SESSION_KEY, $token);
        }
        return $token;
    }

    public function verify(mixed $submitted): bool
    {
        $expected = $this->session->get(self::SESSION_KEY);
        return is_string($submitted) && $submitted !== ''
            && is_string($expected) && $expected !== ''
            && hash_equals($expected, $submitted);
    }

    /** New token after login/logout so a pre-auth token cannot be reused. */
    public function rotate(): void
    {
        $this->session->set(self::SESSION_KEY, bin2hex(random_bytes(32)));
    }
}
