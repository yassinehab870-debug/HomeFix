<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Registers routes and matches an incoming method + path to one of them.
 */
final class Router
{
    /** @var Route[] */
    private array $routes = [];

    /** @var string[] Middleware applied to every route declared inside group(). */
    private array $groupMiddleware = [];

    /** @param array{0: class-string, 1: string}|callable $handler */
    public function get(string $pattern, $handler): Route
    {
        return $this->add('GET', $pattern, $handler);
    }

    /** @param array{0: class-string, 1: string}|callable $handler */
    public function post(string $pattern, $handler): Route
    {
        return $this->add('POST', $pattern, $handler);
    }

    /** @param array{0: class-string, 1: string}|callable $handler */
    public function add(string $method, string $pattern, $handler): Route
    {
        $route = new Route(strtoupper($method), $pattern, $handler);
        if ($this->groupMiddleware !== []) {
            $route->middleware(...$this->groupMiddleware);
        }
        $this->routes[] = $route;
        return $route;
    }

    /**
     * Declare several routes that share middleware.
     *
     * @param string[] $middleware
     */
    public function group(array $middleware, callable $define): void
    {
        $previous = $this->groupMiddleware;
        $this->groupMiddleware = array_merge($previous, $middleware);
        $define($this);
        $this->groupMiddleware = $previous;
    }

    /**
     * @return array{0: Route, 1: array<string, string>}
     * @throws HttpException 404 when no pattern matches, 405 when only the method differs.
     */
    public function match(string $method, string $path): array
    {
        $method = strtoupper($method);
        $path = Request::normalizePath($path);
        $methodMismatch = false;

        foreach ($this->routes as $route) {
            $params = $route->matchPath($path);
            if ($params === null) {
                continue;
            }
            if ($route->method() === $method || ($method === 'HEAD' && $route->method() === 'GET')) {
                return [$route, $params];
            }
            $methodMismatch = true;
        }

        throw new HttpException($methodMismatch ? 405 : 404);
    }

    /** @return Route[] */
    public function routes(): array
    {
        return $this->routes;
    }
}
