<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Core\ValidationException;
use App\Factories\AdminFactory;
use App\Factories\CustomerFactory;
use App\Factories\TechnicianFactory;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\UserService;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeCategoryRepository;
use Tests\Fakes\InMemoryAuditLogRepository;
use Tests\Fakes\InMemoryNotificationRepository;
use Tests\Fakes\InMemoryUserRepository;
use Tests\Fakes\TestEvents;

final class UserServiceTest extends TestCase
{
    private InMemoryUserRepository $users;
    private UserService $service;
    private InMemoryAuditLogRepository $audit;

    private InMemoryNotificationRepository $notifications;

    protected function setUp(): void
    {
        $this->users = new InMemoryUserRepository();
        $this->audit = new InMemoryAuditLogRepository();
        $this->notifications = new InMemoryNotificationRepository();
        $this->service = new UserService($this->users, new FakeCategoryRepository(), new CustomerFactory(), new TechnicianFactory(), new AdminFactory(), TestEvents::dispatcher($this->notifications, $this->audit));
    }

    /** @return array<string, string> */
    private function customerInput(array $overrides = []): array
    {
        return $overrides + [
            'full_name' => 'Sara Ahmed',
            'email' => 'Sara@Example.com',
            'phone' => '01001234567',
            'address' => '15 Road 9, Maadi',
            'password' => 'Demo@1234',
            'confirm_password' => 'Demo@1234',
        ];
    }

    /** @return array<string, string> */
    private function errorsOf(callable $fn): array
    {
        try {
            $fn();
        } catch (ValidationException $e) {
            return $e->errors();
        }
        self::fail('Expected ValidationException');
    }

    public function testRegistersCustomerWithNormalisedEmailHashedPasswordAndProfile(): void
    {
        $user = $this->service->registerCustomer($this->customerInput());

        self::assertSame('sara@example.com', $user->email());
        self::assertSame(User::ROLE_CUSTOMER, $user->roleId());
        self::assertTrue($user->verifyPassword('Demo@1234'));
        self::assertNotSame('Demo@1234', $user->passwordHash());
        self::assertSame('15 Road 9, Maadi', $this->users->customerProfile((int) $user->id())?->address());
    }

    public function testCustomerValidationMessages(): void
    {
        $errors = $this->errorsOf(fn () => $this->service->registerCustomer($this->customerInput([
            'full_name' => 'S4ra',
            'email' => 'not-an-email',
            'phone' => '0123',
            'address' => '',
            'password' => 'weakpass',
            'confirm_password' => 'different',
        ])));

        self::assertSame([
            'full_name', 'email', 'phone', 'password', 'confirm_password', 'address',
        ], array_keys($errors));
        self::assertSame('Passwords do not match.', $errors['confirm_password']);
        self::assertSame('Address is required.', $errors['address']);
    }

    public function testEmailMustBeUniqueAcrossAllRolesForNewAccounts(): void
    {
        $this->service->registerTechnician([
            'full_name' => 'Sara Ahmed', 'email' => 'sara@example.com', 'phone' => '01111111111', 'category_id' => '1',
            'password' => 'Demo@1234', 'confirm_password' => 'Demo@1234',
        ]);

        $errors = $this->errorsOf(fn () => $this->service->registerCustomer($this->customerInput()));
        self::assertSame(UserService::EMAIL_TAKEN, $errors['email']);
    }

    public function testPhoneIsUniquePerRoleOnly(): void
    {
        $this->service->registerCustomer($this->customerInput());

        $errors = $this->errorsOf(fn () => $this->service->registerCustomer($this->customerInput(['email' => 'other@example.com'])));
        self::assertSame(UserService::PHONE_TAKEN, $errors['phone']);

        // Same phone as a technician is allowed (D12).
        $tech = $this->service->registerTechnician([
            'full_name' => 'Ahmed Hassan', 'email' => 'ahmed@example.com', 'phone' => '01001234567', 'category_id' => '2',
            'password' => 'Demo@1234', 'confirm_password' => 'Demo@1234',
        ]);
        self::assertSame(User::ROLE_TECHNICIAN, $tech->roleId());
    }

    public function testTechnicianNeedsAnActiveCategoryAndValidExperience(): void
    {
        $input = [
            'full_name' => 'Ahmed Hassan', 'email' => 'ahmed@example.com', 'phone' => '01011223344',
            'password' => 'Demo@1234', 'confirm_password' => 'Demo@1234',
        ];

        $errors = $this->errorsOf(fn () => $this->service->registerTechnician($input + ['category_id' => '9', 'experience_years' => '61']));
        self::assertSame('Please select a valid specialty from the list.', $errors['category_id']);
        self::assertSame('Years of experience must be between 0 and 60.', $errors['experience_years']);

        $user = $this->service->registerTechnician($input + ['category_id' => '1', 'experience_years' => '', 'bio' => '  ']);
        $profile = $this->users->technicianProfile((int) $user->id());
        self::assertSame(1, $profile?->categoryId());
        self::assertSame(0, $profile?->experienceYears());
        self::assertNull($profile?->bio(), 'Blank optional fields stored as NULL');
        self::assertFalse($profile?->isVerified(), 'New technicians wait for admin verification');
    }

    public function testNewTechnicianIsAnnouncedToActiveAdmins(): void
    {
        $admin = $this->users->add(new User(null, User::ROLE_ADMIN, 'HomeFix Admin', 'admin@homefix.com', null, 'x'));
        $this->users->add(new User(null, User::ROLE_ADMIN, 'Old Admin', 'old@homefix.com', null, 'x', User::STATUS_SUSPENDED));

        $this->service->registerTechnician([
            'full_name' => 'Karim Adel', 'email' => 'karim@example.com', 'phone' => '01011223355',
            'password' => 'Demo@1234', 'confirm_password' => 'Demo@1234', 'category_id' => '1', 'experience_years' => '4',
        ]);

        self::assertSame([$admin->id()], $this->notifications->recipients(), 'suspended admins are not told');
        self::assertStringStartsWith('New technician Karim Adel (', $this->notifications->sent[0]['message']);
        self::assertSame('/admin/technicians', $this->notifications->sent[0]['link']);
        self::assertSame([], $this->audit->actions(), 'a self-signup is not an admin action');
    }

    public function testCreateAdminHasNoPhoneAndIsAudited(): void
    {
        $creator = $this->users->add(new User(null, User::ROLE_ADMIN, 'HomeFix Admin', 'admin@homefix.com', null, 'x'));

        $admin = $this->service->createAdmin($creator, [
            'full_name' => 'Second Admin', 'email' => 'ops@homefix.com', 'password' => 'Admin@1234', 'confirm_password' => 'Admin@1234',
        ]);

        self::assertSame(User::ROLE_ADMIN, $admin->roleId());
        self::assertNull($admin->phone());
        self::assertSame(AuditLog::ADMIN_CREATE, $this->audit->last()?->action());
        self::assertSame($creator->id(), $this->audit->last()?->adminId());
        self::assertSame($admin->id(), $this->audit->last()?->targetId());
    }

    public function testUpdateProfileAllowsKeepingOwnPhone(): void
    {
        $user = $this->service->registerCustomer($this->customerInput());

        $this->service->updateProfile($user, ['full_name' => 'Sara A. Ahmed', 'phone' => '01001234567', 'address' => 'New address', 'district' => 'Maadi']);

        self::assertSame('Sara A. Ahmed', $this->users->findById((int) $user->id())?->fullName());
        self::assertSame('Maadi', $this->users->customerProfile((int) $user->id())?->district());
    }

    public function testChangePasswordChecksCurrentAndStrength(): void
    {
        $user = $this->service->registerCustomer($this->customerInput());

        $errors = $this->errorsOf(fn () => $this->service->changePassword($user, [
            'current_password' => 'Wrong@1234', 'password' => 'Demo@1234', 'confirm_password' => 'Demo@1234',
        ]));
        self::assertSame('Current password is incorrect.', $errors['current_password']);
        self::assertSame('New password must be different from the current one.', $errors['password']);

        $this->service->changePassword($user, [
            'current_password' => 'Demo@1234', 'password' => 'Fresh#5678', 'confirm_password' => 'Fresh#5678',
        ]);
        self::assertTrue($this->users->findById((int) $user->id())?->verifyPassword('Fresh#5678'));
    }
}
