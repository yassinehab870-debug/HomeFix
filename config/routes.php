<?php

declare(strict_types=1);

use App\Controllers\AdminAccountController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\NotificationController;
use App\Controllers\ProfileController;
use App\Controllers\RegisterController;
use App\Core\Router;

/*
 * Route table. Handlers are [Controller::class, 'method'].
 * Middleware: guest (signed-out only), auth (signed-in, active), role:<roles> (after auth).
 * CSRF is checked globally on every POST.
 */
return static function (Router $router): void {
    // ----- Public -----
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/select-role', [HomeController::class, 'selectRole']);

    // ----- Authentication (FR-1.1–1.6) -----
    $router->group(['guest'], static function (Router $r): void {
        $r->get('/{role:customer|technician|admin}/login', [AuthController::class, 'showLogin']);
        $r->post('/{role:customer|technician|admin}/login', [AuthController::class, 'login']);
        $r->get('/{role:customer|technician}/signup', [RegisterController::class, 'show']);
        $r->post('/{role:customer|technician}/signup', [RegisterController::class, 'store']);
    });
    $router->post('/logout', [AuthController::class, 'logout']);

    // ----- Every signed-in user -----
    $router->group(['auth'], static function (Router $r): void {
        $r->get('/profile', [ProfileController::class, 'edit']);
        $r->post('/profile', [ProfileController::class, 'update']);
        $r->post('/profile/password', [ProfileController::class, 'updatePassword']);
        $r->post('/notifications/read-all', [NotificationController::class, 'readAll']);
        $r->post('/notifications/{id:\d+}/read', [NotificationController::class, 'read']);
    });

    // ----- Customer -----
    $router->group(['auth', 'role:customer'], static function (Router $r): void {
        $r->get('/customer/dashboard', [DashboardController::class, 'customer']);
    });

    // ----- Technician -----
    $router->group(['auth', 'role:technician'], static function (Router $r): void {
        $r->get('/technician/dashboard', [DashboardController::class, 'technician']);
    });

    // ----- Admin -----
    $router->group(['auth', 'role:admin'], static function (Router $r): void {
        $r->get('/admin/dashboard', [DashboardController::class, 'admin']);
        $r->get('/admin/admins/new', [AdminAccountController::class, 'create']);
        $r->post('/admin/admins/new', [AdminAccountController::class, 'store']);
    });
};
