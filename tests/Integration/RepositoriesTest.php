<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Config;
use App\Core\Database;
use App\Database\Migrator;
use App\Models\CustomerProfile;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Repositories\LoginAttemptRepository;
use App\Repositories\MenuRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\StatsRepository;
use App\Repositories\UserRepository;
use App\Services\MenuService;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * PDO repositories against a throwaway database built from database/*.sql with the demo seed.
 * Never touches homefix_db. Skipped when MySQL is not reachable.
 */
final class RepositoriesTest extends TestCase
{
    private static ?PDO $pdo = null;
    private static string $database = '';

    public static function setUpBeforeClass(): void
    {
        $config = (array) Config::get('app.database', []);
        try {
            self::$pdo = new PDO(
                sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $config['host'] ?? '127.0.0.1', (int) ($config['port'] ?? 3306)),
                (string) ($config['user'] ?? 'root'),
                (string) ($config['password'] ?? ''),
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
            );
        } catch (\PDOException $e) {
            self::$pdo = null;
            return;
        }
        self::$database = 'homefix_phpunit_' . bin2hex(random_bytes(4));
        self::$pdo->exec('CREATE DATABASE `' . self::$database . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        self::$pdo->exec('USE `' . self::$database . '`');
        (new Migrator(self::$pdo, BASE_PATH . '/database'))->run(true);
        Database::setConnection(self::$pdo);
    }

    public static function tearDownAfterClass(): void
    {
        Database::setConnection(null);
        if (self::$pdo !== null && str_starts_with(self::$database, 'homefix_phpunit_')) {
            self::$pdo->exec('DROP DATABASE IF EXISTS `' . self::$database . '`');
        }
    }

    protected function setUp(): void
    {
        if (self::$pdo === null) {
            self::markTestSkipped('MySQL is not reachable.');
        }
    }

    private function db(): Database
    {
        return Database::getInstance();
    }

    public function testFindsSeededUsersByEmailAndRole(): void
    {
        $users = new UserRepository($this->db());

        $sara = $users->findByEmail(' SARA.AHMED@example.com ', User::ROLE_CUSTOMER);
        self::assertNotNull($sara);
        self::assertTrue($sara->verifyPassword('Demo@1234'));
        self::assertNull($users->findByEmail('sara.ahmed@example.com', User::ROLE_TECHNICIAN));
        self::assertSame('Maadi, Cairo', $users->customerProfile((int) $sara->id())?->district());

        $mahmoud = $users->findByEmail('mahmoud.elsayed@example.com', User::ROLE_TECHNICIAN);
        $profile = $users->technicianProfile((int) $mahmoud?->id());
        self::assertSame('Electrical', $profile?->categoryName());
        self::assertSame('3.00', $profile?->ratingLabel());
    }

    public function testCreateWritesUserAndProfileAtomically(): void
    {
        $users = new UserRepository($this->db());
        $hash = password_hash('Demo@1234', PASSWORD_BCRYPT, ['cost' => 4]);

        $created = $users->create(new User(null, User::ROLE_TECHNICIAN, 'New Tech', 'newtech@example.com', '01099990000', $hash), new TechnicianProfile(0, 1, null, 'Giza', 4, null));
        self::assertNotNull($created->id());
        self::assertFalse($users->technicianProfile((int) $created->id())?->isVerified());

        // Invalid category: the profile insert fails, so the user row must be rolled back too.
        try {
            $users->create(new User(null, User::ROLE_TECHNICIAN, 'Bad Tech', 'badtech@example.com', '01099990001', $hash), new TechnicianProfile(0, 999999));
            self::fail('Expected a foreign key error');
        } catch (\PDOException $e) {
            self::assertNull($users->findByEmail('badtech@example.com', User::ROLE_TECHNICIAN), 'Transaction rolled back');
        }
    }

    public function testUniquenessChecks(): void
    {
        $users = new UserRepository($this->db());
        $sara = $users->findByEmail('sara.ahmed@example.com', User::ROLE_CUSTOMER);

        self::assertTrue($users->emailTaken('Sara.Ahmed@example.com'));
        self::assertFalse($users->emailTaken('sara.ahmed@example.com', $sara?->id()));
        self::assertTrue($users->phoneTaken('01001234567', User::ROLE_CUSTOMER));
        self::assertFalse($users->phoneTaken('01001234567', User::ROLE_TECHNICIAN));
        self::assertFalse($users->phoneTaken('01001234567', User::ROLE_CUSTOMER, $sara?->id()));
    }

    public function testProfileAndPasswordUpdates(): void
    {
        $users = new UserRepository($this->db());
        $omar = $users->findByEmail('omar.youssef@example.com', User::ROLE_CUSTOMER);
        $id = (int) $omar?->id();

        $users->updateAccount($id, 'Omar Y.', '01112345679');
        $users->updateCustomerProfile($id, 'New Address', null);
        $users->updatePassword($id, password_hash('Fresh#5678', PASSWORD_BCRYPT, ['cost' => 4]));

        $fresh = $users->findById($id);
        self::assertSame('Omar Y.', $fresh?->fullName());
        self::assertSame('01112345679', $fresh?->phone());
        self::assertTrue($fresh?->verifyPassword('Fresh#5678'));
        self::assertNull($users->customerProfile($id)?->district());
    }

    public function testLoginAttemptsWindowAndClear(): void
    {
        $attempts = new LoginAttemptRepository($this->db());
        $now = time();
        $attempts->record('x@example.com', '1.1.1.1', $now - 1000);
        $attempts->record('x@example.com', '1.1.1.1', $now - 100);
        $attempts->record('x@example.com', '1.1.1.1', $now - 50);
        $attempts->record('x@example.com', '2.2.2.2', $now - 50);

        self::assertSame(['count' => 2, 'last' => $now - 50], $attempts->failuresSince('x@example.com', '1.1.1.1', $now - 900));
        $attempts->clear('x@example.com', '1.1.1.1');
        self::assertSame(0, $attempts->failuresSince('x@example.com', '1.1.1.1', 0)['count']);
        self::assertSame(1, $attempts->failuresSince('x@example.com', '2.2.2.2', 0)['count']);
    }

    public function testMenuFromDatabaseBuildsTheSeededTree(): void
    {
        $tree = (new MenuService(new MenuRepository($this->db())))->forRole(User::ROLE_TECHNICIAN, '/technician/offers');
        $labels = array_map(static fn ($i) => $i->label(), $tree);

        self::assertSame(['Dashboard', 'Find Work', 'My Work', 'Account'], $labels);
        self::assertTrue($tree[2]->isActive());
        self::assertSame('My Offers', $tree[2]->children()[0]->label());
        self::assertTrue($tree[2]->children()[0]->isActive());
    }

    public function testNotificationsBelongToTheirOwner(): void
    {
        $users = new UserRepository($this->db());
        $notifications = new NotificationRepository($this->db());
        $mona = (int) $users->findByEmail('mona.khalil@example.com', User::ROLE_CUSTOMER)?->id();
        $sara = (int) $users->findByEmail('sara.ahmed@example.com', User::ROLE_CUSTOMER)?->id();

        $notifications->create($mona, 'Test message', '/customer/requests');
        $latest = $notifications->latestForUser($mona, 1)[0];
        self::assertSame('Test message', $latest->message());

        self::assertFalse($notifications->markRead((int) $latest->id(), $sara), 'Cannot mark another user\'s notification');
        self::assertTrue($notifications->markRead((int) $latest->id(), $mona));
        $notifications->markAllRead($mona);
        self::assertSame(0, $notifications->unreadCount($mona));
    }

    public function testDashboardCounters(): void
    {
        $users = new UserRepository($this->db());
        $stats = new StatsRepository($this->db());
        $sara = (int) $users->findByEmail('sara.ahmed@example.com', User::ROLE_CUSTOMER)?->id();
        $ahmed = (int) $users->findByEmail('ahmed.hassan@example.com', User::ROLE_TECHNICIAN)?->id();

        self::assertSame(['total' => 5, 'pending' => 1, 'assigned' => 2, 'completed' => 2], $stats->forCustomer($sara));
        $tech = $stats->forTechnician($ahmed, 1);
        self::assertSame(1, $tech['active_offers']);
        self::assertSame(2, $tech['assigned']);
        self::assertSame(1, $tech['completed']);
        self::assertSame(19, $stats->forAdmin()['requests']);
    }
}
