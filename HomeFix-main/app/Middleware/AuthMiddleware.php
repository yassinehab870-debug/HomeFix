<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\RedirectResponse;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuthService;

/**
 * "auth": the route needs a signed-in, active account. Guests go to the login page of the
 * portal they tried to open; a user suspended mid-session is signed out at once.
 */
final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(private AuthService $auth, private Session $session)
    {
    }

    public function handle(Request $request, callable $next, array $params = []): Response
    {
        $user = $this->auth->user();

        if ($user === null) {
            $this->session->flash('error', 'Please sign in to continue.');
            return new RedirectResponse(self::loginPathFor($request->path()));
        }

        if (!$user->isActive()) {
            $this->auth->forgetUser();
            $this->session->flash('error', AuthService::SUSPENDED_ERROR);
            return new RedirectResponse('/' . $user->role() . '/login');
        }

        return $next($request);
    }

    public static function loginPathFor(string $path): string
    {
        if (preg_match('#^/(customer|technician|admin)(/|$)#', $path, $m) === 1) {
            return '/' . $m[1] . '/login';
        }
        return '/select-role';
    }
}
