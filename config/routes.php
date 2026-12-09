<?php

declare(strict_types=1);

use App\Controllers\HomeController;
use App\Core\RedirectResponse;
use App\Core\Router;

/*
 * Route table. Handlers are [Controller::class, 'method'].
 */
return static function (Router $router): void {
    // ----- Public -----
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/select-role', [HomeController::class, 'selectRole']);

    // ----- Temporary bridges to Phase 1 pages -----
    // Each bridge is removed when its module is rebuilt in MVC (checkpoints 3–6).
    // Then the Phase 1 file becomes a 301 shim pointing the other way.
    $bridges = [
        '/customer/login'      => 'customer/login.php',
        '/customer/signup'     => 'customer/signup.php',
        '/customer/dashboard'  => 'customer/dashboard.php',
        '/technician/login'    => 'technician/login.php',
        '/technician/signup'   => 'technician/signup.php',
        '/technician/dashboard' => 'technician/dashboard.php',
        '/admin/login'         => 'admin/login.php',
        '/admin/dashboard'     => 'admin/dashboard.php',
        '/admin/admins/new'    => 'admin/signup.php',
    ];
    foreach ($bridges as $path => $file) {
        $router->get($path, static fn (): RedirectResponse => RedirectResponse::toUrl(asset($file)));
    }
};
