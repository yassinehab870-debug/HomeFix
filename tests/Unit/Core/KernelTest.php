<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\App;
use App\Core\Container;
use App\Core\Csrf;
use App\Core\Kernel;
use App\Core\RedirectResponse;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\ValidationException;
use App\Core\View;
use App\Middleware\CsrfMiddleware;
use App\Middleware\MiddlewareInterface;
use PHPUnit\Framework\TestCase;

final class KernelTest extends TestCase
{
    private Container $container;
    private Router $router;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->container = new Container();
        (require BASE_PATH . '/config/services.php')($this->container);
        App::setContainer($this->container);
        $this->router = new Router();
        TraceMiddleware::$log = [];
    }

    protected function tearDown(): void
    {
        App::setContainer(null);
    }

    private function kernel(): Kernel
    {
        return new Kernel($this->container, $this->router, [
            'csrf' => CsrfMiddleware::class,
            'trace' => TraceMiddleware::class,
        ], ['csrf']);
    }

    public function testDispatchesClosureHandlerWithRouteParams(): void
    {
        $this->router->get('/items/{id}', static fn (Request $r): Response => new Response('item ' . $r->param('id')));

        $response = $this->kernel()->handle(new Request('GET', '/items/9'));

        self::assertSame(200, $response->status());
        self::assertSame('item 9', $response->body());
    }

    public function testMiddlewareRunsInDeclaredOrderWithParams(): void
    {
        $this->router->get('/x', static function (): Response {
            TraceMiddleware::$log[] = 'controller';
            return new Response('ok');
        })->middleware('trace:first', 'trace:second');

        $this->kernel()->handle(new Request('GET', '/x'));

        self::assertSame(['first', 'second', 'controller'], TraceMiddleware::$log);
    }

    public function testUnknownRouteRenders404Page(): void
    {
        $response = $this->kernel()->handle(new Request('GET', '/missing'));

        self::assertSame(404, $response->status());
        self::assertStringContainsString('could not be found', $response->body());
    }

    public function testPostWithoutCsrfTokenIsRejectedWith403(): void
    {
        $this->router->post('/form', static fn (): Response => new Response('saved'));

        $response = $this->kernel()->handle(new Request('POST', '/form', [], ['title' => 'x']));

        self::assertSame(403, $response->status());
        self::assertStringContainsString('session expired', $response->body());
    }

    public function testPostWithValidCsrfTokenReachesController(): void
    {
        $this->router->post('/form', static fn (): Response => new Response('saved'));
        /** @var Csrf $csrf */
        $csrf = $this->container->get(Csrf::class);

        $response = $this->kernel()->handle(new Request('POST', '/form', [], [Csrf::FIELD => $csrf->token()]));

        self::assertSame('saved', $response->body());
    }

    public function testValidationExceptionRedirectsBackWithErrorsAndOldInput(): void
    {
        $this->router->get('/form', static function (): Response {
            throw new ValidationException(['title' => 'Title is required.'], ['title' => '', 'password' => 'secret']);
        });

        $request = new Request('GET', '/form', [], [], [], [
            'HTTP_HOST' => 'localhost',
            'HTTP_REFERER' => 'http://localhost/HomeFix/customer/requests/new',
        ]);
        $response = $this->kernel()->handle($request);

        self::assertInstanceOf(RedirectResponse::class, $response);
        self::assertSame('http://localhost/HomeFix/customer/requests/new', $response->header('Location'));

        /** @var Session $session */
        $session = $this->container->get(Session::class);
        $session->ageFlashData();
        self::assertSame(['title' => 'Title is required.'], $session->getFlash('errors'));
        self::assertSame(['title' => ''], $session->getFlash('old'), 'Password is never flashed back');
    }

    public function testForeignRefererIsIgnoredToPreventOpenRedirect(): void
    {
        $this->router->get('/form', static function (): Response {
            throw ValidationException::withMessage('title', 'Title is required.');
        });

        $request = new Request('GET', '/form', [], [], [], [
            'HTTP_HOST' => 'localhost',
            'HTTP_REFERER' => 'https://evil.example/phish',
        ]);
        $response = $this->kernel()->handle($request);

        self::assertSame('/HomeFix/form', $response->header('Location'));
    }

    public function testUnexpectedExceptionRendersGeneric500WithoutLeakingDetails(): void
    {
        $this->router->get('/boom', static function (): Response {
            throw new \RuntimeException('SQLSTATE secret details');
        });

        $response = $this->kernel()->handle(new Request('GET', '/boom'));

        self::assertSame(500, $response->status());
        self::assertStringNotContainsString('SQLSTATE', $response->body());
    }

    public function testRedirectResponseResolvesAppPaths(): void
    {
        self::assertSame('/HomeFix/customer/dashboard', (new RedirectResponse('/customer/dashboard'))->location());
        self::assertSame('/HomeFix/customer/login.php', RedirectResponse::toUrl('/HomeFix/customer/login.php')->location());
        self::assertInstanceOf(View::class, $this->container->get(View::class));
    }
}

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
