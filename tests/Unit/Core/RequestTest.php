<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Request;
use PHPUnit\Framework\TestCase;

final class RequestTest extends TestCase
{
    public function testDetectsBasePathFromScriptName(): void
    {
        self::assertSame('/HomeFix', Request::detectBasePath('/HomeFix/index.php'));
        self::assertSame('', Request::detectBasePath('/index.php'));
    }

    public function testStripsBasePathAndFrontControllerName(): void
    {
        self::assertSame('/customer/login', Request::stripBasePath('/HomeFix/customer/login', '/HomeFix'));
        self::assertSame('/select-role', Request::stripBasePath('/HomeFix/index.php/select-role', '/HomeFix'));
        self::assertSame('/', Request::stripBasePath('/homefix/', '/HomeFix'));
    }

    public function testNormalisesPath(): void
    {
        self::assertSame('/', Request::normalizePath(''));
        self::assertSame('/a/b', Request::normalizePath('a//b/'));
    }

    public function testPostInputTakesPrecedenceOverQuery(): void
    {
        $request = new Request('post', '/x', ['name' => 'query'], ['name' => 'post']);

        self::assertSame('POST', $request->method());
        self::assertTrue($request->isPost());
        self::assertSame('post', $request->input('name'));
        self::assertSame('fallback', $request->input('missing', 'fallback'));
    }

    public function testStringInputIsTrimmedAndIgnoresArrays(): void
    {
        $request = new Request('POST', '/x', [], ['title' => '  Leak  ', 'tags' => ['a']]);

        self::assertSame('Leak', $request->string('title'));
        self::assertSame('', $request->string('tags'));
    }

    public function testRouteParamsAreImmutable(): void
    {
        $original = new Request('GET', '/customer/requests/5');
        $withParams = $original->withRouteParams(['id' => '5']);

        self::assertNull($original->param('id'));
        self::assertSame(5, $withParams->intParam('id'));
    }

    public function testDetectsHttps(): void
    {
        self::assertTrue((new Request('GET', '/', [], [], [], ['HTTPS' => 'on']))->isSecure());
        self::assertFalse((new Request('GET', '/', [], [], [], ['HTTPS' => 'off']))->isSecure());
    }
}
