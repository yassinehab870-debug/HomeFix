<?php

declare(strict_types=1);

use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\RoleMiddleware;

/*
 * Middleware aliases used in config/routes.php, and the aliases applied to every request.
 */
return [
    'aliases' => [
        'csrf'  => CsrfMiddleware::class,
        'auth'  => AuthMiddleware::class,
        'role'  => RoleMiddleware::class,
        'guest' => GuestMiddleware::class,
    ],
    'global' => ['csrf'],
];
