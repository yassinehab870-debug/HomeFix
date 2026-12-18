<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Config;
use App\Database\Migrator;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Runs the real SQL scripts against a throwaway database that this test creates and drops.
 * Never touches homefix_db. Skipped when MySQL is not reachable.
 */
final class MigratorTest extends TestCase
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
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (\PDOException $e) {
            self::$pdo = null;
            return;
        }
        self::$database = 'homefix_phpunit_' . bin2hex(random_bytes(4));
        self::$pdo->exec('CREATE DATABASE `' . self::$database . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        self::$pdo->exec('USE `' . self::$database . '`');
    }

    public static function tearDownAfterClass(): void
    {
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

    private function migrator(): Migrator
    {
        return new Migrator(self::$pdo, BASE_PATH . '/database');
    }

    private function scalar(string $sql): int
    {
        return (int) self::$pdo->query($sql)->fetchColumn();
    }

    public function testCopiesPhase1AccountsAndIsRerunnable(): void
    {
        $hash = password_hash('Old@12345', PASSWORD_DEFAULT);
        self::$pdo->exec("CREATE TABLE admins (id INT AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(100), email VARCHAR(100), password VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        self::$pdo->exec("CREATE TABLE customers (id INT AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(100), email VARCHAR(100), phone VARCHAR(20), address VARCHAR(255), password VARCHAR(255), status ENUM('active','suspended') DEFAULT 'active', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        self::$pdo->exec("CREATE TABLE technicians (id INT AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(100), email VARCHAR(100), phone VARCHAR(20), specialty VARCHAR(100), service_area VARCHAR(150), experience_years INT, bio TEXT, is_verified TINYINT(1) DEFAULT 0, rating_avg DECIMAL(3,2) DEFAULT 5.00, status ENUM('active','suspended') DEFAULT 'active', password VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        $insert = self::$pdo->prepare('INSERT INTO admins (full_name, email, password) VALUES (?, ?, ?)');
        $insert->execute(['Root', 'Root@HomeFix.com', $hash]);
        $insert = self::$pdo->prepare('INSERT INTO customers (full_name, email, phone, address, password) VALUES (?, ?, ?, ?, ?)');
        $insert->execute(['Same Person', 'same@example.com', '01011111111', 'Cairo', $hash]);
        $insert = self::$pdo->prepare('INSERT INTO technicians (full_name, email, phone, specialty, experience_years, password) VALUES (?, ?, ?, ?, ?, ?)');
        $insert->execute(['Same Person', 'same@example.com', '01011111111', 'HVAC & AC Repair', 75, $hash]);

        $this->migrator()->run();
        $this->migrator()->run();

        self::assertSame(3, $this->scalar('SELECT COUNT(*) FROM users'), 'No duplicates after a second run');
        self::assertSame(1, $this->scalar("SELECT COUNT(*) FROM users WHERE role_id = 3 AND email = 'root@homefix.com'"), 'Emails are lowercased');
        self::assertSame(2, $this->scalar("SELECT COUNT(*) FROM users WHERE email = 'same@example.com'"), 'Same email allowed once per role (D16)');

        $tech = self::$pdo->query("SELECT tp.*, c.name AS category FROM technician_profiles tp JOIN categories c ON c.id = tp.category_id")->fetch();
        self::assertSame('HVAC', $tech['category'], 'Specialty mapped to canonical category');
        self::assertSame(60, (int) $tech['experience_years'], 'Experience clamped to 0-60');
        self::assertNull($tech['rating_avg'], 'Placeholder 5.00 rating reset (D5)');

        $stored = (string) self::$pdo->query('SELECT password FROM users WHERE role_id = 1')->fetchColumn();
        self::assertTrue(password_verify('Old@12345', $stored), 'Phase 1 password still works');

        self::assertSame(1, $this->scalar('SELECT COUNT(*) FROM admins'), 'Phase 1 tables untouched');
        self::assertSame(1, $this->scalar('SELECT COUNT(*) FROM users WHERE role_id = 3'), 'No default admin when one was migrated');
    }

    /** @depends testCopiesPhase1AccountsAndIsRerunnable */
    public function testSeedCoversEveryStatusAndKeepsDataConsistent(): void
    {
        $this->migrator()->run(true);
        $this->migrator()->run(true);

        self::assertSame(19, $this->scalar('SELECT COUNT(*) FROM service_requests'), 'Seed requests inserted once');
        self::assertSame(6, $this->scalar('SELECT COUNT(DISTINCT status) FROM service_requests'));
        self::assertSame(4, $this->scalar('SELECT COUNT(DISTINCT status) FROM offers'));
        self::assertSame(0, $this->scalar(
            "SELECT COUNT(*) FROM service_requests WHERE status IN ('accepted','in_progress','completed') AND (accepted_offer_id IS NULL OR assigned_technician_id IS NULL)"
        ), 'Every assigned job points at its accepted offer');
        self::assertSame(0, $this->scalar(
            "SELECT COUNT(*) FROM reviews rv JOIN service_requests r ON r.id = rv.request_id WHERE r.status <> 'completed'"
        ), 'Reviews only on completed requests');
        self::assertSame('3.00', (string) self::$pdo->query(
            "SELECT tp.rating_avg FROM technician_profiles tp JOIN users u ON u.id = tp.user_id WHERE u.email = 'mahmoud.elsayed@example.com'"
        )->fetchColumn(), 'Hidden review still counts in the average (D5)');
    }

    /** @depends testCopiesPhase1AccountsAndIsRerunnable */
    public function testMenuTreeIsSelfReferencingAndTwoLevelsDeep(): void
    {
        self::assertSame(26, $this->scalar('SELECT COUNT(*) FROM menu_items'));
        self::assertSame(10, $this->scalar('SELECT COUNT(*) FROM menu_items WHERE parent_id IS NULL'));
        self::assertSame(0, $this->scalar(
            'SELECT COUNT(*) FROM menu_items c JOIN menu_items p ON p.id = c.parent_id WHERE p.parent_id IS NOT NULL'
        ), 'No third level');
        self::assertSame(0, $this->scalar(
            'SELECT COUNT(*) FROM menu_items WHERE parent_id IS NULL AND route IS NULL AND id NOT IN (SELECT parent_id FROM (SELECT parent_id FROM menu_items WHERE parent_id IS NOT NULL) x)'
        ), 'Every heading has children');
    }

    public function testForeignKeysRejectOrphansAndChecksRejectBadValues(): void
    {
        $this->expectException(\PDOException::class);
        self::$pdo->exec("INSERT INTO reviews (request_id, customer_id, technician_id, rating) VALUES (999999, 1, 1, 5)");
    }

    public function testRatingCheckConstraint(): void
    {
        $this->expectException(\PDOException::class);
        self::$pdo->exec(
            "INSERT INTO reviews (request_id, customer_id, technician_id, rating)
             SELECT r.id, r.customer_id, r.assigned_technician_id, 9 FROM service_requests r WHERE r.status = 'accepted' LIMIT 1"
        );
    }
}
