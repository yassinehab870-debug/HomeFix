<?php

declare(strict_types=1);

use App\Core\Container;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;

/*
 * Service wiring for the DI container. Concrete classes not listed here are autowired.
 * Repository interface → PDO implementation bindings are added here as modules arrive.
 */
return static function (Container $c): void {
    $c->singleton(Session::class, static fn (): Session => new Session());
    $c->singleton(Csrf::class, static fn (Container $c): Csrf => new Csrf($c->get(Session::class)));
    $c->singleton(View::class, static fn (): View => new View(BASE_PATH . '/app/Views'));
    $c->singleton(Router::class, static fn (): Router => new Router());
    $c->singleton(Database::class, static fn (): Database => Database::getInstance());
};
