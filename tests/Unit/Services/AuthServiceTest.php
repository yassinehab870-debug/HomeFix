<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Core\Csrf;
use App\Core\Session;
use App\Exceptions\AuthenticationException;
use App\Models\User;
use App\Services\AuthService;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FixedClock;
use Tests\Fakes\InMemoryLoginAttemptRepository;
use Tests\Fakes\InMemoryUserRepository;

final class AuthServiceTest extends TestCase
{
    private InMemoryUserRepository $users;
    private InMemoryLoginAttemptRepository $attempts;
    private FixedClock $clock;
    private Session $session;
    private Csrf $csrf;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->users = new InMemoryUserRepository();
        $this->attempts = new InMemoryLoginAttemptRepository();
        $this->clock = new FixedClock();
        $this->session = new Session();
        $this->csrf = new Csrf($this->session);
    }

    private function service(): AuthService
    {
        return new AuthService($this->users, $this->attempts, $this->session, $this->csrf, $this->clock);
    }

    private function addUser(int $role = User::ROLE_CUSTOMER, string $status = User::STATUS_ACTIVE, string $email = 'sara@example.com'): User
    {
        return $this->users->add(new User(null, $role, 'Sara Ahmed', $email, '01001234567', password_hash('Demo@1234', PASSWORD_BCRYPT, ['cost' => 4]), $status));
    }

    private function failsWith(callable $fn, string $message): void
    {
        try {
            $fn();
            self::fail('Expected AuthenticationException');
        } catch (AuthenticationException $e) {
            self::assertSame($message, $e->getMessage());
        }
    }

    public function testSuccessfulLoginStoresUserAndRotatesCsrf(): void
    {
        $user = $this->addUser();
        $oldToken = $this->csrf->token();

        $result = $this->service()->attempt('customer', '  SARA@Example.com ', 'Demo@1234', '1.2.3.4');

        self::assertSame($user->id(), $result->id());
        self::assertSame($user->id(), $this->session->get('auth_user_id'));
        self::assertFalse($this->csrf->verify($oldToken), 'CSRF token rotated on login');
    }

    public function testWrongPasswordAndUnknownEmailGiveTheSameGenericError(): void
    {
        $this->addUser();
        $auth = $this->service();

        $this->failsWith(fn () => $auth->attempt('customer', 'sara@example.com', 'Wrong@1234', '1.2.3.4'), AuthService::GENERIC_ERROR);
        $this->failsWith(fn () => $auth->attempt('customer', 'nobody@example.com', 'Wrong@1234', '1.2.3.4'), AuthService::GENERIC_ERROR);
        self::assertNull($this->session->get('auth_user_id'));
    }

    public function testAccountOfAnotherRoleCannotLogInThroughThisPortal(): void
    {
        $this->addUser(User::ROLE_TECHNICIAN);

        $this->failsWith(fn () => $this->service()->attempt('customer', 'sara@example.com', 'Demo@1234', '1.2.3.4'), AuthService::GENERIC_ERROR);
    }

    public function testSuspendedMessageOnlyAfterCorrectPassword(): void
    {
        $this->addUser(User::ROLE_CUSTOMER, User::STATUS_SUSPENDED);
        $auth = $this->service();

        $this->failsWith(fn () => $auth->attempt('customer', 'sara@example.com', 'Wrong@1234', '1.2.3.4'), AuthService::GENERIC_ERROR);
        $this->failsWith(fn () => $auth->attempt('customer', 'sara@example.com', 'Demo@1234', '1.2.3.4'), AuthService::SUSPENDED_ERROR);
        self::assertNull($this->session->get('auth_user_id'));
    }

    public function testEmptyFieldsAreRejectedWithoutRecordingAnAttempt(): void
    {
        $this->failsWith(fn () => $this->service()->attempt('customer', '', '', '1.2.3.4'), 'Please fill in all fields.');
        self::assertSame([], $this->attempts->attempts);
    }

    public function testFiveFailuresLockTheEmailAndIpForFiveMinutes(): void
    {
        $this->addUser();
        $auth = $this->service();
        for ($i = 0; $i < AuthService::MAX_ATTEMPTS; $i++) {
            $this->failsWith(fn () => $auth->attempt('customer', 'sara@example.com', 'Wrong@1234', '1.2.3.4'), AuthService::GENERIC_ERROR);
            $this->clock->advance(10);
        }

        // Even the correct password is refused while locked.
        $this->failsWith(
            fn () => $auth->attempt('customer', 'sara@example.com', 'Demo@1234', '1.2.3.4'),
            'Too many failed login attempts. Please try again in 5 minutes.'
        );

        // Another IP is not affected.
        self::assertNotNull($auth->attempt('customer', 'sara@example.com', 'Demo@1234', '9.9.9.9'));

        $this->clock->advance(AuthService::LOCKOUT_SECONDS);
        self::assertNotNull($this->service()->attempt('customer', 'sara@example.com', 'Demo@1234', '1.2.3.4'));
        self::assertSame(0, $this->attempts->failuresSince('sara@example.com', '1.2.3.4', 0)['count'], 'Success clears failures');
    }

    public function testFailuresOutsideTheWindowDoNotCount(): void
    {
        $this->addUser();
        $auth = $this->service();
        for ($i = 0; $i < AuthService::MAX_ATTEMPTS - 1; $i++) {
            $this->failsWith(fn () => $auth->attempt('customer', 'sara@example.com', 'Wrong@1234', '1.2.3.4'), AuthService::GENERIC_ERROR);
        }
        $this->clock->advance(AuthService::WINDOW_SECONDS + 1);
        $this->failsWith(fn () => $auth->attempt('customer', 'sara@example.com', 'Wrong@1234', '1.2.3.4'), AuthService::GENERIC_ERROR);

        self::assertSame(0, $auth->lockoutRemaining('sara@example.com', '1.2.3.4'));
    }

    public function testUserIsReloadedFromRepositoryAndLogoutClearsIt(): void
    {
        $user = $this->addUser();
        $_SESSION['auth_user_id'] = $user->id();

        $auth = $this->service();
        self::assertSame('sara@example.com', $auth->user()?->email());
        self::assertTrue($auth->check());

        $auth->logout();
        self::assertNull($auth->user());
        self::assertSame([], $_SESSION);
    }

    public function testForgetUserKeepsTheSessionForFlashMessages(): void
    {
        $user = $this->addUser();
        $_SESSION['auth_user_id'] = $user->id();
        $auth = $this->service();
        $auth->user();

        $auth->forgetUser();
        $this->session->flash('error', 'Suspended');

        self::assertNull($auth->user());
        self::assertArrayHasKey('_flash_next', $_SESSION);
    }

    public function testGarbageSessionValueMeansGuest(): void
    {
        $_SESSION['auth_user_id'] = 'abc';
        self::assertNull($this->service()->user());
    }
}
