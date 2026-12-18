<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\HttpException;
use App\Core\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router();
        $this->router->get('/', ['HomeController', 'index']);
        $this->router->get('/customer/requests', ['RequestController', 'index']);
        $this->router->get('/customer/requests/{id:\d+}', ['RequestController', 'show']);
        $this->router->post('/customer/requests/{id:\d+}/cancel', ['RequestController', 'cancel']);
        $this->router->get('/categories/{slug}', ['CategoryController', 'show']);
    }

    public function testMatchesStaticRoute(): void
    {
        [$route, $params] = $this->router->match('GET', '/customer/requests');

        self::assertSame(['RequestController', 'index'], $route->handler());
        self::assertSame([], $params);
    }

    public function testMatchesRootPath(): void
    {
        [$route] = $this->router->match('GET', '/');
        self::assertSame(['HomeController', 'index'], $route->handler());
    }

    public function testExtractsNumericParameter(): void
    {
        [$route, $params] = $this->router->match('GET', '/customer/requests/42');

        self::assertSame(['RequestController', 'show'], $route->handler());
        self::assertSame(['id' => '42'], $params);
    }

    public function testRegexConstraintRejectsNonNumericId(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(404);
        $this->router->match('GET', '/customer/requests/abc');
    }

    public function testDefaultPlaceholderMatchesAnySegment(): void
    {
        [, $params] = $this->router->match('GET', '/categories/hvac-repair');
        self::assertSame(['slug' => 'hvac-repair'], $params);
    }

    public function testTrailingAndDoubleSlashesAreNormalised(): void
    {
        [$route] = $this->router->match('GET', '//customer//requests/');
        self::assertSame(['RequestController', 'index'], $route->handler());
    }

    public function testUnknownPathThrows404(): void
    {
        try {
            $this->router->match('GET', '/does-not-exist');
            self::fail('Expected 404');
        } catch (HttpException $e) {
            self::assertSame(404, $e->statusCode());
        }
    }

    public function testWrongMethodThrows405(): void
    {
        try {
            $this->router->match('GET', '/customer/requests/7/cancel');
            self::fail('Expected 405');
        } catch (HttpException $e) {
            self::assertSame(405, $e->statusCode());
        }
    }

    public function testHeadRequestMatchesGetRoute(): void
    {
        [$route] = $this->router->match('HEAD', '/customer/requests');
        self::assertSame('GET', $route->method());
    }

    public function testGroupAppliesMiddlewareOnlyInsideGroup(): void
    {
        $router = new Router();
        $router->group(['auth', 'role:admin'], static function (Router $r): void {
            $r->get('/admin/dashboard', ['AdminController', 'index'])->middleware('extra');
        });
        $router->get('/public', ['HomeController', 'index']);

        [$admin] = $router->match('GET', '/admin/dashboard');
        [$public] = $router->match('GET', '/public');

        self::assertSame(['auth', 'role:admin', 'extra'], $admin->middlewareAliases());
        self::assertSame([], $public->middlewareAliases());
    }
}
