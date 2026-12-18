<?php

declare(strict_types=1);

/**
 * Helper for Phase 1 URL shims (decision D2): old *.php pages permanently redirect
 * to their MVC routes, so nothing the instructors saw in Phase 1 returns 404.
 *
 * Usage in a shim file:  require __DIR__ . '/../app/legacy.php'; legacy_redirect('/customer/login');
 */
function legacy_redirect(string $route): void
{
    require_once __DIR__ . '/bootstrap.php';

    // Folder of the shim relative to the app root: "" for user_select.php, "/customer" for customer/login.php.
    $shimDir = str_replace('\\', '/', dirname((string) realpath((string) $_SERVER['SCRIPT_FILENAME'])));
    $relative = substr($shimDir, strlen(str_replace('\\', '/', (string) realpath(BASE_PATH))));

    // URL folder of the shim minus that relative part = app base path (e.g. "/HomeFix").
    $urlDir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
    $base = $relative !== '' && str_ends_with(strtolower($urlDir), strtolower($relative))
        ? substr($urlDir, 0, -strlen($relative))
        : $urlDir;

    App\Core\Config::set('app.base_path', $base);

    header('Location: ' . url($route, $_GET), true, 301);
    exit;
}
