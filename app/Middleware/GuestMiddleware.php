<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\RedirectResponse;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuthService;

/** "guest": login and signup pages send an already signed-in user to their dashboard. */
final class GuestMiddleware implements MiddlewareInterface
{
    public function __construct(private AuthService $auth)
    {
    }

    public function handle(Request $request, callable $next, array $params = []): Response
    {
        $user = $this->auth->user();
        if ($user !== null && $user->isActive()) {
            return new RedirectResponse($user->homePath());
        }

        return $next($request);
    }
}
