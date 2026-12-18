<?php

declare(strict_types=1);

namespace Tests\Unit\Middleware;

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\RedirectResponse;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\RoleMiddleware;
use App\Models\User;
use App\Services\AuthService;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FixedClock;
use Tests\Fakes\InMemoryLoginAttemptRepository;
use Tests\Fakes\InMemoryUserRepository;

final class AuthMiddlewareTest extends TestCase
{
    private InMemoryUserRepository $users;
    private Session $session;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->users = new InMemoryUserRepository();
        $this->session = new Session();
    }

    private function auth(): AuthService
    {
        return new AuthService($this->users, new InMemoryLoginAttemptRepository(), $this->session, new Csrf($this->session), new FixedClock());
    }

    private function signIn(int $role, string $status = User::STATUS_ACTIVE): void
    {
        $user = $this->users->add(new User(null, $role, 'Test User', 'u@example.com', null, 'x', $status));
        $_SESSION['auth_user_id'] = $user->id();
    }

    private function next(): callable
    {
        return static fn (Request $r): Response => new Response('reached');
    }

    public function testGuestIsSentToThePortalLogin(): void
    {
        $response = (new AuthMiddleware($this->auth(), $this->session))->handle(new Request('GET', '/technician/jobs'), $this->next());

        self::assertInstanceOf(RedirectResponse::class, $response);
        self::assertSame('/HomeFix/technician/login', $response->header('Location'));
        $this->session->ageFlashData();
        self::assertSame('Please sign in to continue.', $this->session->getFlash('error'));
    }

    public function testGuestOnSharedPageGoesToRoleSelection(): void
    {
        self::assertSame('/select-role', AuthMiddleware::loginPathFor('/profile'));
        self::assertSame('/admin/login', AuthMiddleware::loginPathFor('/admin'));
        self::assertSame('/select-role', AuthMiddleware::loginPathFor('/administrator'));
    }

    public function testActiveUserPassesThrough(): void
    {
        $this->signIn(User::ROLE_CUSTOMER);
        $response = (new AuthMiddleware($this->auth(), $this->session))->handle(new Request('GET', '/customer/dashboard'), $this->next());

        self::assertSame('reached', $response->body());
    }

    public function testUserSuspendedMidSessionIsSignedOut(): void
    {
        $this->signIn(User::ROLE_TECHNICIAN, User::STATUS_SUSPENDED);
        $response = (new AuthMiddleware($this->auth(), $this->session))->handle(new Request('GET', '/technician/dashboard'), $this->next());

        self::assertSame('/HomeFix/technician/login', $response->header('Location'));
        self::assertArrayNotHasKey('auth_user_id', $_SESSION);
    }

    public function testRoleMiddlewareAllowsListedRolesOnly(): void
    {
        $this->signIn(User::ROLE_CUSTOMER);
        $auth = $this->auth();

        self::assertSame('reached', (new RoleMiddleware($auth))->handle(new Request('GET', '/x'), $this->next(), ['admin', 'customer'])->body());

        try {
            (new RoleMiddleware($auth))->handle(new Request('GET', '/admin/dashboard'), $this->next(), ['admin']);
            self::fail('Expected 403');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode());
        }
    }

    public function testGuestMiddlewareRedirectsSignedInUsersToTheirDashboard(): void
    {
        $guest = (new GuestMiddleware($this->auth()))->handle(new Request('GET', '/customer/login'), $this->next());
        self::assertSame('reached', $guest->body());

        $this->signIn(User::ROLE_ADMIN);
        $response = (new GuestMiddleware($this->auth()))->handle(new Request('GET', '/customer/login'), $this->next());
        self::assertSame('/HomeFix/admin/dashboard', $response->header('Location'));
    }
}
