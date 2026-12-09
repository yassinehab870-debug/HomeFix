<?php

declare(strict_types=1);

namespace App\Core;

/**
 * One route definition: HTTP method + path pattern + handler + middleware aliases.
 *
 * Patterns support placeholders: "/customer/requests/{id}" (any segment) or
 * "/customer/requests/{id:\d+}" (custom regex).
 */
final class Route
{
    private string $regex;

    /** @var string[] */
    private array $paramNames = [];

    /** @var string[] */
    private array $middleware = [];

    /**
     * @param array{0: class-string, 1: string}|callable $handler
     */
    public function __construct(
        private string $method,
        private string $pattern,
        private $handler
    ) {
        $this->pattern = Request::normalizePath($pattern);
        $this->regex = $this->compile($this->pattern);
    }

    private function compile(string $pattern): string
    {
        $regex = preg_replace_callback(
            '#\{([a-zA-Z_][a-zA-Z0-9_]*)(?::([^}]+))?\}#',
            function (array $m): string {
                $this->paramNames[] = $m[1];
                return '(?P<' . $m[1] . '>' . ($m[2] ?? '[^/]+') . ')';
            },
            $pattern
        );
        return '#^' . $regex . '$#i';
    }

    /** Add middleware aliases, e.g. ->middleware('auth', 'role:admin'). */
    public function middleware(string ...$aliases): self
    {
        array_push($this->middleware, ...$aliases);
        return $this;
    }

    /**
     * @return array<string, string>|null Route parameters when the path matches, otherwise null.
     */
    public function matchPath(string $path): ?array
    {
        if (preg_match($this->regex, $path, $matches) !== 1) {
            return null;
        }
        $params = [];
        foreach ($this->paramNames as $name) {
            $params[$name] = $matches[$name];
        }
        return $params;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function pattern(): string
    {
        return $this->pattern;
    }

    /** @return array{0: class-string, 1: string}|callable */
    public function handler()
    {
        return $this->handler;
    }

    /** @return string[] */
    public function middlewareAliases(): array
    {
        return $this->middleware;
    }
}
