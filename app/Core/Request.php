<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Immutable wrapper around the incoming HTTP request.
 */
final class Request
{
    /** @var array<string, string> */
    private array $routeParams = [];

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, mixed> $files
     * @param array<string, mixed> $server
     */
    public function __construct(
        private string $method,
        private string $path,
        private array $query = [],
        private array $post = [],
        private array $files = [],
        private array $server = []
    ) {
        $this->method = strtoupper($method);
        $this->path = self::normalizePath($path);
    }

    public static function fromGlobals(string $basePath): self
    {
        $query = $_GET;
        if (isset($query['route']) && is_string($query['route'])) {
            $path = $query['route'];
            unset($query['route']);
        } else {
            $path = self::stripBasePath((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), $basePath);
        }

        return new self(
            (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            $path,
            $query,
            $_POST,
            $_FILES,
            $_SERVER
        );
    }

    /**
     * Base path of the app inside the web root, e.g. "/HomeFix" for /HomeFix/index.php.
     */
    public static function detectBasePath(string $scriptName): string
    {
        $dir = str_replace('\\', '/', dirname($scriptName));
        return ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');
    }

    public static function stripBasePath(string $uriPath, string $basePath): string
    {
        $path = rawurldecode($uriPath);
        if ($basePath !== '' && str_starts_with(strtolower($path), strtolower($basePath))) {
            $path = substr($path, strlen($basePath));
        }
        if (str_starts_with($path, '/index.php')) {
            $path = substr($path, strlen('/index.php'));
        }
        return $path;
    }

    public static function normalizePath(string $path): string
    {
        $path = '/' . trim($path, '/');
        return preg_replace('#/+#', '/', $path) ?? '/';
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    /**
     * Value from POST body first, then the query string.
     */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $this->query[$key] ?? $default;
    }

    /** Trimmed string input; arrays and missing keys become the default. */
    public function string(string $key, string $default = ''): string
    {
        $value = $this->input($key);
        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return array_merge($this->query, $this->post);
    }

    /** @return array<string, mixed> */
    public function post(): array
    {
        return $this->post;
    }

    /** @return array<string, mixed>|null */
    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        return is_array($file) ? $file : null;
    }

    /** @return array<string, mixed> raw $_FILES entries (use Validator::normalizeFiles to read one) */
    public function files(): array
    {
        return $this->files;
    }

    public function server(string $key, ?string $default = null): ?string
    {
        $value = $this->server[$key] ?? null;
        return is_scalar($value) ? (string) $value : $default;
    }

    /**
     * True when PHP threw the whole POST body away because it was bigger than post_max_size
     * (then $_POST and $_FILES are empty, so even the CSRF token is missing).
     */
    public function exceedsPostLimit(?int $limitBytes = null): bool
    {
        $length = (int) ($this->server('CONTENT_LENGTH', '0') ?? '0');
        $limit = $limitBytes ?? self::iniBytes((string) ini_get('post_max_size'));
        return $this->isPost() && $limit > 0 && $length > $limit && $this->post === [] && $this->files === [];
    }

    /** "40M" → 41943040 (php.ini shorthand). */
    public static function iniBytes(string $value): int
    {
        $value = trim($value);
        $number = (int) $value;
        return match (strtoupper(substr($value, -1))) {
            'G' => $number * 1024 ** 3,
            'M' => $number * 1024 ** 2,
            'K' => $number * 1024,
            default => $number,
        };
    }

    public function ip(): string
    {
        return $this->server('REMOTE_ADDR', '0.0.0.0') ?? '0.0.0.0';
    }

    public function isSecure(): bool
    {
        $https = strtolower($this->server('HTTPS', '') ?? '');
        return ($https !== '' && $https !== 'off') || $this->server('SERVER_PORT') === '443';
    }

    public function referer(): ?string
    {
        return $this->server('HTTP_REFERER');
    }

    /** The Referer only when it points at this same host, otherwise null (prevents open redirects). */
    public function sameOriginReferer(): ?string
    {
        $referer = $this->referer();
        $host = $this->server('HTTP_HOST');
        if ($referer === null || $host === null) {
            return null;
        }
        $port = parse_url($referer, PHP_URL_PORT);
        $refererHost = parse_url($referer, PHP_URL_HOST) . ($port ? ':' . $port : '');

        return strcasecmp($refererHost, $host) === 0 ? $referer : null;
    }

    /** @param array<string, string> $params */
    public function withRouteParams(array $params): self
    {
        $clone = clone $this;
        $clone->routeParams = $params;
        return $clone;
    }

    public function param(string $name, ?string $default = null): ?string
    {
        return $this->routeParams[$name] ?? $default;
    }

    public function intParam(string $name): int
    {
        return (int) ($this->routeParams[$name] ?? 0);
    }
}
