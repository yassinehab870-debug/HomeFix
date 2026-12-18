<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Core\ValidationException;
use App\Factories\AdminFactory;
use App\Factories\CustomerFactory;
use App\Factories\TechnicianFactory;
use App\Models\AuditLog;
use App\Models\CustomerProfile;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Repositories\UserRepositoryInterface;
use App\Services\UploadService;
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
    private string $idUploadDir;
    /** @var string[] */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        $this->users = new InMemoryUserRepository();
        $this->audit = new InMemoryAuditLogRepository();
        $this->notifications = new InMemoryNotificationRepository();
        $this->idUploadDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'homefix_tech_ids_' . bin2hex(random_bytes(4));
        mkdir($this->idUploadDir);
        $uploads = new UploadService($this->idUploadDir, static fn (string $from, string $to): bool => copy($from, $to));
        $this->service = new UserService(
            $this->users,
            new FakeCategoryRepository(),
            new CustomerFactory(),
            new TechnicianFactory(),
            new AdminFactory(),
            TestEvents::dispatcher($this->notifications, $this->audit),
            $uploads
        );
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        foreach (glob($this->idUploadDir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            unlink($file);
        }
        if (is_dir($this->idUploadDir)) {
            rmdir($this->idUploadDir);
        }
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
    private function technicianInput(array $overrides = []): array
    {
        return $overrides + [
            'full_name'        => 'Karim Adel',
            'email'            => 'karim@example.com',
            'phone'            => '01011223344',
            'category_id'      => '1',
            'password'         => 'Demo@1234',
            'confirm_password' => 'Demo@1234',
        ];
    }

    /**
     * @param string[] $extraPaths
     * @return array<string, mixed>
     */
    private function idPhotos(int $count, array $extraPaths = []): array
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        );
        $paths = $extraPaths;
        for ($i = 0; $i < $count; $i++) {
            $path = (string) tempnam(sys_get_temp_dir(), 'hfid');
            file_put_contents($path, $png);
            $this->tempFiles[] = $path;
            $paths[] = $path;
        }
        return ['id_photos' => [
            'name'     => array_map(static fn (string $p): string => basename($p) . '.png', $paths),
            'type'     => array_fill(0, count($paths), 'image/png'),
            'tmp_name' => $paths,
            'error'    => array_fill(0, count($paths), UPLOAD_ERR_OK),
            'size'     => array_map('filesize', $paths),
        ]];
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

    public function testTechnicianRegistrationAcceptsZeroOneOrTwoValidIdPhotos(): void
    {
        $emptyFiles = ['id_photos' => [
            'name' => [''], 'type' => [''], 'tmp_name' => [''], 'error' => [UPLOAD_ERR_NO_FILE], 'size' => [0],
        ]];
        $u0 = $this->service->registerTechnician(
            $this->technicianInput(['email' => 't0@example.com', 'phone' => '01011110000']),
            $emptyFiles
        );
        $p0 = $this->users->technicianProfile((int) $u0->id());
        self::assertNull($p0?->idFrontPath());
        self::assertNull($p0?->idBackPath());
        self::assertSame([], $p0?->idPhotoPaths());

        $u1 = $this->service->registerTechnician(
            $this->technicianInput(['email' => 't1@example.com', 'phone' => '01011110001']),
            $this->idPhotos(1)
        );
        $p1 = $this->users->technicianProfile((int) $u1->id());
        self::assertMatchesRegularExpression('/^[a-f0-9]{32}\.png$/', (string) $p1?->idFrontPath());
        self::assertNull($p1?->idBackPath());
        self::assertCount(1, $p1?->idPhotoPaths() ?? []);
        self::assertFileExists($this->idUploadDir . DIRECTORY_SEPARATOR . $p1?->idFrontPath());

        $u2 = $this->service->registerTechnician(
            $this->technicianInput(['email' => 't2@example.com', 'phone' => '01011110002']),
            $this->idPhotos(2)
        );
        $p2 = $this->users->technicianProfile((int) $u2->id());
        self::assertMatchesRegularExpression('/^[a-f0-9]{32}\.png$/', (string) $p2?->idFrontPath());
        self::assertMatchesRegularExpression('/^[a-f0-9]{32}\.png$/', (string) $p2?->idBackPath());
        self::assertNotSame($p2?->idFrontPath(), $p2?->idBackPath());
        self::assertCount(2, $p2?->idPhotoPaths() ?? []);
        self::assertFileExists($this->idUploadDir . DIRECTORY_SEPARATOR . $p2?->idFrontPath());
        self::assertFileExists($this->idUploadDir . DIRECTORY_SEPARATOR . $p2?->idBackPath());
    }

    public function testTechnicianRegistrationRejectsMoreThanTwoIdPhotosNonImagesAndOversizedFiles(): void
    {
        $tooMany = $this->errorsOf(
            fn () => $this->service->registerTechnician($this->technicianInput(), $this->idPhotos(3))
        );
        self::assertSame('You can upload at most 2 files.', $tooMany['id_photos']);

        $fake = (string) tempnam(sys_get_temp_dir(), 'hfevil');
        file_put_contents($fake, '<?php echo "not an image";');
        $this->tempFiles[] = $fake;
        $nonImage = $this->errorsOf(
            fn () => $this->service->registerTechnician($this->technicianInput(), $this->idPhotos(0, [$fake]))
        );
        self::assertSame('Only JPG, PNG or WebP images are allowed.', $nonImage['id_photos']);

        $oversized = $this->idPhotos(1);
        $oversized['id_photos']['size'][0] = 6 * 1024 * 1024;
        $tooBig = $this->errorsOf(
            fn () => $this->service->registerTechnician($this->technicianInput(), $oversized)
        );
        self::assertSame('Each file must be 5 MB or smaller.', $tooBig['id_photos']);

        self::assertSame([], glob($this->idUploadDir . DIRECTORY_SEPARATOR . '*'));
        self::assertSame([], $this->users->technicians);
    }

    public function testTechnicianRegistrationCleansUpUploadedFilesWhenInsertFails(): void
    {
        $failingRepo = new class ($this->users) implements UserRepositoryInterface {
            public function __construct(private InMemoryUserRepository $inner)
            {
            }

            public function findById(int $id): ?User
            {
                return $this->inner->findById($id);
            }

            public function findByEmail(string $email, int $roleId): ?User
            {
                return $this->inner->findByEmail($email, $roleId);
            }

            public function emailTaken(string $email, ?int $exceptUserId = null): bool
            {
                return $this->inner->emailTaken($email, $exceptUserId);
            }

            public function phoneTaken(string $phone, int $roleId, ?int $exceptUserId = null): bool
            {
                return $this->inner->phoneTaken($phone, $roleId, $exceptUserId);
            }

            public function create(User $user, CustomerProfile|TechnicianProfile|null $profile = null): User
            {
                throw new \RuntimeException('Simulated DB insert failure');
            }

            public function customerProfile(int $userId): ?CustomerProfile
            {
                return $this->inner->customerProfile($userId);
            }

            public function technicianProfile(int $userId): ?TechnicianProfile
            {
                return $this->inner->technicianProfile($userId);
            }

            public function updateAccount(int $userId, string $fullName, ?string $phone): void
            {
                $this->inner->updateAccount($userId, $fullName, $phone);
            }

            public function updateCustomerProfile(int $userId, string $address, ?string $district): void
            {
                $this->inner->updateCustomerProfile($userId, $address, $district);
            }

            public function updateTechnicianProfile(
                int $userId,
                ?string $serviceArea,
                int $experienceYears,
                ?string $bio
            ): void
            {
                $this->inner->updateTechnicianProfile($userId, $serviceArea, $experienceYears, $bio);
            }

            public function updatePassword(int $userId, string $passwordHash): void
            {
                $this->inner->updatePassword($userId, $passwordHash);
            }

            public function technicianDirectory(): array
            {
                return $this->inner->technicianDirectory();
            }

            public function customerDirectory(): array
            {
                return $this->inner->customerDirectory();
            }

            public function admins(): array
            {
                return $this->inner->admins();
            }

            public function setStatus(int $userId, string $status): void
            {
                $this->inner->setStatus($userId, $status);
            }

            public function setVerified(int $technicianId, bool $verified, ?int $adminId): void
            {
                $this->inner->setVerified($technicianId, $verified, $adminId);
            }
        };

        $uploads = new UploadService(
            $this->idUploadDir,
            static fn (string $from, string $to): bool => copy($from, $to)
        );
        $service = new UserService(
            $failingRepo,
            new FakeCategoryRepository(),
            new CustomerFactory(),
            new TechnicianFactory(),
            new AdminFactory(),
            TestEvents::dispatcher($this->notifications, $this->audit),
            $uploads
        );

        try {
            $service->registerTechnician($this->technicianInput(), $this->idPhotos(2));
            self::fail('Expected RuntimeException');
        } catch (\RuntimeException $e) {
            self::assertSame('Simulated DB insert failure', $e->getMessage());
        }

        self::assertSame([], glob($this->idUploadDir . DIRECTORY_SEPARATOR . '*'));
    }
}
