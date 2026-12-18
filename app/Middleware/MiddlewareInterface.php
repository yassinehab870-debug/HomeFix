<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;

/**
 * A step in the request pipeline. Call $next($request) to continue, or return a response to stop.
 */
interface MiddlewareInterface
{
    /**
     * @param callable(Request): Response $next
     * @param string[]                    $params Arguments from the alias, e.g. "role:admin" → ['admin'].
     */
    public function handle(Request $request, callable $next, array $params = []): Response;
}
