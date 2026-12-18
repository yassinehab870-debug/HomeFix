<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuthService;

/**
 * "role:admin" or "role:customer,technician": the signed-in user must have one of the
 * listed roles, otherwise 403. Always placed after "auth".
 */
final class RoleMiddleware implements MiddlewareInterface
{
    public function __construct(private AuthService $auth)
    {
    }

    public function handle(Request $request, callable $next, array $params = []): Response
    {
        $user = $this->auth->user();
        if ($user === null || !in_array($user->role(), $params, true)) {
            throw new HttpException(403);
        }

        return $next($request);
    }
}
