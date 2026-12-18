<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Core\Request;
use App\Core\Response;
use App\Middleware\MiddlewareInterface;

/** Test double, used by KernelTest. */
final class TraceMiddleware implements MiddlewareInterface
{
    /** @var string[] */
    public static array $log = [];

    public function handle(Request $request, callable $next, array $params = []): Response
    {
        self::$log[] = $params[0] ?? 'trace';
        return $next($request);
    }
}
