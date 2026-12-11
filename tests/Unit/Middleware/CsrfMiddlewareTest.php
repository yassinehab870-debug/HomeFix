<?php

declare(strict_types=1);

namespace Tests\Unit\Middleware;

use App\Core\BusinessRuleException;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Middleware\CsrfMiddleware;
use PHPUnit\Framework\TestCase;

/** NFR-1.2 CSRF, plus the oversized-upload case where PHP drops the token with the body. */
final class CsrfMiddlewareTest extends TestCase
{
    private CsrfMiddleware $middleware;
    private Csrf $csrf;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->csrf = new Csrf(new Session());
        $this->middleware = new CsrfMiddleware($this->csrf);
    }

    public function testOversizedPostGetsAClearMessageInsteadOf403(): void
    {
        $tooBig = Request::iniBytes((string) ini_get('post_max_size')) + 1;
        $request = new Request('POST', '/customer/requests', [], [], [], ['CONTENT_LENGTH' => (string) $tooBig]);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage(CsrfMiddleware::TOO_LARGE);
        $this->middleware->handle($request, static fn (): Response => new Response('reached'));
    }

    public function testMissingTokenIs403AndValidTokenPasses(): void
    {
        try {
            $this->middleware->handle(new Request('POST', '/x', [], ['a' => '1']), static fn (): Response => new Response('reached'));
            self::fail('Expected 403');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode());
        }

        $ok = new Request('POST', '/x', [], [Csrf::FIELD => $this->csrf->token()]);
        self::assertSame('reached', $this->middleware->handle($ok, static fn (): Response => new Response('reached'))->body());
    }
}
