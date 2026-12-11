<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\BusinessRuleException;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

/**
 * Rejects any POST without a valid _csrf_token (NFR-1.2). Applied globally by the Kernel.
 */
final class CsrfMiddleware implements MiddlewareInterface
{
    public const TOO_LARGE = 'The upload was too large and could not be received. Each photo must be 5 MB or smaller.';

    public function __construct(private Csrf $csrf)
    {
    }

    public function handle(Request $request, callable $next, array $params = []): Response
    {
        if ($request->exceedsPostLimit()) {
            throw new BusinessRuleException(self::TOO_LARGE);
        }
        if ($request->isPost() && !$this->csrf->verify($request->input(Csrf::FIELD))) {
            // 403 rather than the non-standard 419: Apache turns unknown status codes into 500.
            throw new HttpException(403, HttpException::CSRF_MESSAGE);
        }
        return $next($request);
    }
}
