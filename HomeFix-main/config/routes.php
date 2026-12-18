<?php

declare(strict_types=1);

use App\Controllers\Admin\AdminAccountController;
use App\Controllers\Admin\AuditLogController;
use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\MarketplaceController;
use App\Controllers\Admin\MenuController;
use App\Controllers\Admin\UserModerationController;
use App\Controllers\AuthController;
use App\Controllers\CustomerRequestController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\NotificationController;
use App\Controllers\ProfileController;
use App\Controllers\RegisterController;
use App\Controllers\TechnicianController;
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
        // FR-5.1
        $r->get('/notifications', [NotificationController::class, 'index']);
        $r->get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
        $r->post('/notifications/read-all', [NotificationController::class, 'readAll']);
        $r->post('/notifications/{id:\d+}/open', [NotificationController::class, 'open']);
        $r->post('/notifications/{id:\d+}/read', [NotificationController::class, 'read']);
    });

    // ----- Customer -----
    $router->group(['auth', 'role:customer'], static function (Router $r): void {
        $r->get('/customer/dashboard', [DashboardController::class, 'customer']);
        // FR-2.1–2.5
        $r->get('/customer/requests', [CustomerRequestController::class, 'index']);
        $r->get('/customer/requests/new', [CustomerRequestController::class, 'create']);
        $r->post('/customer/requests', [CustomerRequestController::class, 'store']);
        $r->get('/customer/requests/{id:\d+}', [CustomerRequestController::class, 'show']);
        $r->get('/customer/requests/{id:\d+}/edit', [CustomerRequestController::class, 'edit']);
        $r->post('/customer/requests/{id:\d+}/edit', [CustomerRequestController::class, 'update']);
        $r->post('/customer/requests/{id:\d+}/cancel', [CustomerRequestController::class, 'cancel']);
        $r->post('/customer/requests/{id:\d+}/offers/{offer:\d+}/accept', [CustomerRequestController::class, 'acceptOffer']);
        $r->post('/customer/requests/{id:\d+}/review', [CustomerRequestController::class, 'review']);
    });

    // ----- Technician -----
    $router->group(['auth', 'role:technician'], static function (Router $r): void {
        $r->get('/technician/dashboard', [DashboardController::class, 'technician']);
        // FR-3.1–3.4
        $r->get('/technician/requests', [TechnicianController::class, 'feed']);
        $r->get('/technician/requests/other', [TechnicianController::class, 'other']);
        $r->post('/technician/requests/{id:\d+}/offers', [TechnicianController::class, 'submitOffer']);
        $r->get('/technician/offers', [TechnicianController::class, 'offers']);
        $r->post('/technician/offers/{id:\d+}', [TechnicianController::class, 'updateOffer']);
        $r->post('/technician/offers/{id:\d+}/withdraw', [TechnicianController::class, 'withdrawOffer']);
        $r->get('/technician/jobs', [TechnicianController::class, 'jobs']);
        $r->post('/technician/jobs/{id:\d+}/start', [TechnicianController::class, 'startJob']);
        $r->post('/technician/jobs/{id:\d+}/complete', [TechnicianController::class, 'completeJob']);
        $r->get('/technician/reviews', [TechnicianController::class, 'reviews']);
    });

    // ----- Admin -----
    $router->group(['auth', 'role:admin'], static function (Router $r): void {
        $r->get('/admin/dashboard', [DashboardController::class, 'admin']);
        // FR-4.2 / 4.3 people
        $r->get('/admin/technicians', [UserModerationController::class, 'technicians']);
        $r->post('/admin/technicians/{id:\d+}/verify', [UserModerationController::class, 'verify']);
        $r->post('/admin/technicians/{id:\d+}/revoke', [UserModerationController::class, 'revoke']);
        $r->get('/admin/customers', [UserModerationController::class, 'customers']);
        $r->post('/admin/users/{id:\d+}/suspend', [UserModerationController::class, 'suspend']);
        $r->post('/admin/users/{id:\d+}/reactivate', [UserModerationController::class, 'reactivate']);
        $r->get('/admin/admins', [AdminAccountController::class, 'index']);
        $r->get('/admin/admins/new', [AdminAccountController::class, 'create']);
        $r->post('/admin/admins/new', [AdminAccountController::class, 'store']);
        // FR-4.5 marketplace moderation
        $r->get('/admin/requests', [MarketplaceController::class, 'requests']);
        $r->post('/admin/requests/{id:\d+}/cancel', [MarketplaceController::class, 'cancelRequest']);
        $r->get('/admin/reviews', [MarketplaceController::class, 'reviews']);
        $r->post('/admin/reviews/{id:\d+}/hide', [MarketplaceController::class, 'hideReview']);
        $r->post('/admin/reviews/{id:\d+}/restore', [MarketplaceController::class, 'restoreReview']);
        // FR-4.4 categories
        $r->get('/admin/categories', [CategoryController::class, 'index']);
        $r->post('/admin/categories', [CategoryController::class, 'store']);
        $r->post('/admin/categories/{id:\d+}/update', [CategoryController::class, 'update']);
        $r->post('/admin/categories/{id:\d+}/toggle', [CategoryController::class, 'toggle']);
        $r->post('/admin/categories/{id:\d+}/delete', [CategoryController::class, 'destroy']);
        // FR-4.6 menu manager
        $r->get('/admin/menu', [MenuController::class, 'index']);
        $r->post('/admin/menu', [MenuController::class, 'store']);
        $r->post('/admin/menu/{id:\d+}/update', [MenuController::class, 'update']);
        $r->post('/admin/menu/{id:\d+}/toggle', [MenuController::class, 'toggle']);
        $r->post('/admin/menu/{id:\d+}/move', [MenuController::class, 'move']);
        $r->post('/admin/menu/{id:\d+}/delete', [MenuController::class, 'destroy']);
        // FR-4.7 audit log
        $r->get('/admin/audit-log', [AuditLogController::class, 'index']);
    });
};
