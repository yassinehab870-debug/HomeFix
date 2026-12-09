<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

/**
 * Rejects any POST without a valid _csrf_token (NFR-1.2). Applied globally by the Kernel.
 */
final class CsrfMiddleware implements MiddlewareInterface
{
    public function __construct(private Csrf $csrf)
    {
    }

    public function handle(Request $request, callable $next, array $params = []): Response
    {
        if ($request->isPost() && !$this->csrf->verify($request->input(Csrf::FIELD))) {
            throw new HttpException(419);
        }
        return $next($request);
    }
}
