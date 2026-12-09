<?php

declare(strict_types=1);

/**
 * HomeFix front controller: every non-asset request enters here (see .htaccess).
 */

use App\Core\App;
use App\Core\Config;
use App\Core\Container;
use App\Core\Kernel;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;

require __DIR__ . '/app/bootstrap.php';

if ((string) Config::get('app.base_path', '') === '') {
    Config::set('app.base_path', Request::detectBasePath((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
}

$container = new Container();
(require BASE_PATH . '/config/services.php')($container);
App::setContainer($container);

/** @var Router $router */
$router = $container->get(Router::class);
(require BASE_PATH . '/config/routes.php')($router);

$request = Request::fromGlobals((string) Config::get('app.base_path'));

Session::start((array) Config::get('app.session', []), $request->isSecure());
/** @var Session $session */
$session = $container->get(Session::class);
$session->ageFlashData();

$middleware = require BASE_PATH . '/config/middleware.php';
$kernel = new Kernel($container, $router, $middleware['aliases'], $middleware['global']);

$kernel->handle($request)->send();
