<?php

declare(strict_types=1);

use App\Middleware\CsrfMiddleware;

/*
 * Middleware aliases used in config/routes.php, and the aliases applied to every request.
 */
return [
    'aliases' => [
        'csrf' => CsrfMiddleware::class,
    ],
    'global' => ['csrf'],
];
