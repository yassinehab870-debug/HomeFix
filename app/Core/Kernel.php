<?php

declare(strict_types=1);

namespace App\Core;

use App\Middleware\MiddlewareInterface;
use RuntimeException;
use Throwable;

/**
 * Front-controller kernel: route → middleware pipeline → controller action → Response.
 * Converts exceptions into error pages or validation redirects.
 */
final class Kernel
{
    /**
     * @param array<string, class-string<MiddlewareInterface>> $aliases e.g. ['auth' => AuthMiddleware::class]
     * @param string[]                                         $global  Aliases run on every route.
     */
    public function __construct(
        private Container $container,
        private Router $router,
        private array $aliases,
        private array $global = []
    ) {
    }

    public function handle(Request $request): Response
    {
        try {
            [$route, $params] = $this->router->match($request->method(), $request->path());
            $request = $request->withRouteParams($params);
            $this->container->instance(Request::class, $request);

            $stack = array_merge($this->global, $route->middlewareAliases());
            return $this->pipeline($stack, fn (Request $r): Response => $this->dispatch($route, $r))($request);
        } catch (ValidationException $e) {
            return $this->backWithErrors($request, $e);
        } catch (HttpException $e) {
            return $this->errorPage($e->statusCode(), $e->getMessage());
        } catch (Throwable $e) {
            $this->log($e);
            $message = Config::get('app.debug', false) ? get_class($e) . ': ' . $e->getMessage() : HttpException::defaultMessage(500);
            return $this->errorPage(500, $message);
        }
    }

    /**
     * @param string[]                    $aliases
     * @param callable(Request): Response $core
     * @return callable(Request): Response
     */
    private function pipeline(array $aliases, callable $core): callable
    {
        $next = $core;
        foreach (array_reverse($aliases) as $alias) {
            [$name, $args] = array_pad(explode(':', $alias, 2), 2, '');
            if (!isset($this->aliases[$name])) {
                throw new RuntimeException("Unknown middleware alias '{$name}'.");
            }
            $middleware = $this->container->get($this->aliases[$name]);
            if (!$middleware instanceof MiddlewareInterface) {
                throw new RuntimeException("Middleware '{$name}' must implement MiddlewareInterface.");
            }
            $params = $args === '' ? [] : explode(',', $args);
            $next = static fn (Request $r): Response => $middleware->handle($r, $next, $params);
        }
        return $next;
    }

    private function dispatch(Route $route, Request $request): Response
    {
        $handler = $route->handler();
        if (is_array($handler)) {
            [$class, $method] = $handler;
            $controller = $this->container->get($class);
            $response = $controller->{$method}($request);
        } else {
            $response = $handler($request);
        }
        if (!$response instanceof Response) {
            throw new RuntimeException('Controller actions must return a Response.');
        }
        return $response;
    }

    private function backWithErrors(Request $request, ValidationException $e): Response
    {
        /** @var Session $session */
        $session = $this->container->get(Session::class);
        $session->flash('errors', $e->errors());
        $session->flash('old', $e->oldInput());
        $session->flash('error', 'Please correct the highlighted fields and try again.');
        return RedirectResponse::toUrl($this->safeBackUrl($request));
    }

    /** Same-origin Referer only, otherwise the current path (prevents open redirects). */
    private function safeBackUrl(Request $request): string
    {
        $referer = $request->referer();
        $host = $request->server('HTTP_HOST');
        if ($referer !== null && $host !== null) {
            $port = parse_url($referer, PHP_URL_PORT);
            $refererHost = parse_url($referer, PHP_URL_HOST) . ($port ? ':' . $port : '');
            if (strcasecmp($refererHost, $host) === 0) {
                return $referer;
            }
        }
        return url($request->path());
    }

    private function errorPage(int $status, string $message): Response
    {
        /** @var View $view */
        $view = $this->container->get(View::class);
        $body = $view->render('errors/error', [
            'title'   => $status . ' — HomeFix',
            'status'  => $status,
            'message' => $message,
        ], 'auth');
        return new Response($body, $status);
    }

    private function log(Throwable $e): void
    {
        $line = sprintf(
            "[%s] %s: %s in %s:%d\n%s\n",
            date('Y-m-d H:i:s'),
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
        );
        @file_put_contents((string) Config::get('app.log_file', BASE_PATH . '/storage/logs/app.log'), $line, FILE_APPEND);
    }
}
