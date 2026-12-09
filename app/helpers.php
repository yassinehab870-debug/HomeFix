<?php

declare(strict_types=1);

/**
 * Global view helpers. Kept small: escaping, URLs, CSRF field, old input, status labels.
 */

use App\Core\App;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Session;

if (!function_exists('e')) {
    /** Escape for HTML text and attributes (NFR-1.4). */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    /**
     * Build an app URL from a route path, honouring the base path and clean-URL setting.
     *
     * @param array<string, scalar> $query
     */
    function url(string $path = '/', array $query = []): string
    {
        $base = rtrim((string) Config::get('app.base_path', ''), '/');
        $path = '/' . ltrim($path, '/');
        if (Config::get('app.clean_urls', true)) {
            $url = $base . ($path === '/' ? '/' : $path);
        } else {
            $url = $base . '/index.php';
            $query = ['route' => $path] + $query;
        }
        return $query === [] ? $url : $url . '?' . http_build_query($query);
    }
}

if (!function_exists('asset')) {
    /** URL of a static file (css/, images/, uploads/). */
    function asset(string $path): string
    {
        return rtrim((string) Config::get('app.base_path', ''), '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('session')) {
    function session(): Session
    {
        /** @var Session $session */
        $session = App::container()->get(Session::class);
        return $session;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        /** @var Csrf $csrf */
        $csrf = App::container()->get(Csrf::class);
        return $csrf->token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="' . Csrf::FIELD . '" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('old')) {
    /** Previously submitted value after a failed validation redirect. */
    function old(string $key, mixed $default = ''): string
    {
        $old = session()->getFlash('old', []);
        $value = is_array($old) && array_key_exists($key, $old) ? $old[$key] : $default;
        return is_scalar($value) ? (string) $value : '';
    }
}

if (!function_exists('field_error')) {
    /** Validation message for one field, or null. */
    function field_error(string $key): ?string
    {
        $errors = session()->getFlash('errors', []);
        return is_array($errors) && isset($errors[$key]) ? (string) $errors[$key] : null;
    }
}

if (!function_exists('status_label')) {
    /** Internal request status → display label (Phase 1 mapping). */
    function status_label(string $status): string
    {
        return match ($status) {
            'pending'     => 'Open',
            'accepted'    => 'Assigned',
            'in_progress' => 'In Progress',
            'completed'   => 'Completed',
            'cancelled'   => 'Cancelled',
            'expired'     => 'Expired',
            default       => ucfirst(str_replace('_', ' ', $status)),
        };
    }
}

if (!function_exists('status_badge_class')) {
    /** CSS badge modifier for a request status (badge-<class>). */
    function status_badge_class(string $status): string
    {
        return match ($status) {
            'pending', 'accepted', 'in_progress', 'completed', 'cancelled' => $status,
            'expired' => 'cancelled',
            default   => 'pending',
        };
    }
}

if (!function_exists('egp')) {
    /** Format an amount in Egyptian pounds, e.g. "1,200 EGP". */
    function egp(float|int|string|null $amount): string
    {
        return number_format((float) $amount) . ' EGP';
    }
}
