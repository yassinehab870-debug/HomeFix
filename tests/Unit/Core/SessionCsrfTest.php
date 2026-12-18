<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Csrf;
use App\Core\Session;
use PHPUnit\Framework\TestCase;

final class SessionCsrfTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testFlashDataLivesForExactlyOneRequest(): void
    {
        $session = new Session();
        $session->flash('success', 'Request submitted.');

        self::assertNull($session->getFlash('success'), 'Not readable in the same request');

        $session->ageFlashData(); // next request
        self::assertSame('Request submitted.', $session->getFlash('success'));

        $session->ageFlashData(); // request after that
        self::assertNull($session->getFlash('success'));
    }

    public function testFlashNowIsReadableImmediately(): void
    {
        $session = new Session();
        $session->flashNow('error', 'Oops');
        self::assertSame('Oops', $session->getFlash('error'));
    }

    public function testBasicKeyValueOperations(): void
    {
        $session = new Session();
        $session->set('user_id', 7);

        self::assertTrue($session->has('user_id'));
        self::assertSame(7, $session->get('user_id'));

        $session->forget('user_id');
        self::assertFalse($session->has('user_id'));
        self::assertSame('none', $session->get('user_id', 'none'));
    }

    public function testCsrfTokenIsStableAndVerifies(): void
    {
        $csrf = new Csrf(new Session());
        $token = $csrf->token();

        self::assertSame(64, strlen($token));
        self::assertSame($token, $csrf->token());
        self::assertTrue($csrf->verify($token));
    }

    public function testCsrfRejectsMissingWrongOrNonStringTokens(): void
    {
        $csrf = new Csrf(new Session());
        $csrf->token();

        self::assertFalse($csrf->verify(null));
        self::assertFalse($csrf->verify(''));
        self::assertFalse($csrf->verify('forged'));
        self::assertFalse($csrf->verify(['array']));
    }

    public function testCsrfRotateInvalidatesOldToken(): void
    {
        $csrf = new Csrf(new Session());
        $old = $csrf->token();
        $csrf->rotate();

        self::assertFalse($csrf->verify($old));
        self::assertTrue($csrf->verify($csrf->token()));
    }
}
