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

if (!function_exists('invalid_class')) {
    /** " is-invalid" when the field failed validation, for the input's class attribute. */
    function invalid_class(string $key): string
    {
        return field_error($key) === null ? '' : ' is-invalid';
    }
}

if (!function_exists('error_for')) {
    /** The field's validation message as a <span class="field-error">, or an empty string. */
    function error_for(string $key): string
    {
        $message = field_error($key);
        return $message === null ? '' : '<span class="field-error" id="' . e($key) . '-error">' . e($message) . '</span>';
    }
}

if (!function_exists('icon')) {
    /** Inline SVG icon (stroke style used across the dashboards). Unknown names give a dot. */
    function icon(?string $name, int $size = 16): string
    {
        $paths = [
            'dashboard' => '<rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/>',
            'requests'  => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
            'plus'      => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
            'list'      => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
            'user'      => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
            'users'     => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'search'    => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
            'briefcase' => '<rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
            'tool'      => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
            'grid'      => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
            'tag'       => '<line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
            'star'      => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
            'shield'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
            'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
            'menu'      => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
            'log'       => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
            'bell'      => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
            'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
            'check'     => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
            'alert'     => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
            'chevron'   => '<polyline points="6 9 12 15 18 9"/>',
            'eye'       => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
            'lock'      => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        ];
        $body = $paths[$name ?? ''] ?? '<circle cx="12" cy="12" r="3"/>';

        return sprintf(
            '<svg width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%2$s</svg>',
            $size,
            $body
        );
    }
}
