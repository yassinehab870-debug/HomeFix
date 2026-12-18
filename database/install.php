<?php

declare(strict_types=1);

/**
 * HomeFix database installer / migrator (command line only).
 *
 *   php database/install.php            create or upgrade the database (schema + migrations)
 *   php database/install.php --seed     also load the demo data (database/seed.sql)
 *   php database/install.php --database=homefix_test --seed   use another database name
 *
 * Connection settings come from .env / config/app.php (XAMPP defaults: root, no password).
 * Nothing is dropped or emptied; it is safe to run again after pulling new migrations.
 * Back up first on a database with real data:
 *   C:\xampp\mysql\bin\mysqldump -u root homefix_db > storage/backups/homefix_db.sql
 */

use App\Core\Config;
use App\Database\Migrator;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this script from the command line.');
}

require dirname(__DIR__) . '/app/bootstrap.php';

$options = getopt('', ['seed', 'database:', 'help']);
if (isset($options['help'])) {
    echo "Usage: php database/install.php [--seed] [--database=name]\n";
    exit(0);
}

$config = (array) Config::get('app.database', []);
$name = (string) ($options['database'] ?? $config['name'] ?? 'homefix_db');
if (preg_match('/^[A-Za-z0-9_]{1,64}$/', $name) !== 1) {
    fwrite(STDERR, "Invalid database name: {$name}\n");
    exit(1);
}

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $config['host'] ?? '127.0.0.1', (int) ($config['port'] ?? 3306)),
        (string) ($config['user'] ?? 'root'),
        (string) ($config['password'] ?? ''),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$name}`");

    echo "HomeFix installer: database `{$name}`\n";
    $migrator = new Migrator($pdo, __DIR__, static function (string $line): void {
        echo '  ' . $line . "\n";
    });
    $migrator->run(isset($options['seed']));

    $counts = $pdo->query(
        "SELECT (SELECT COUNT(*) FROM users) users, (SELECT COUNT(*) FROM categories) categories,
                (SELECT COUNT(*) FROM service_requests) requests, (SELECT COUNT(*) FROM menu_items) menu_items"
    )->fetch();
    printf("Done. users=%d categories=%d requests=%d menu_items=%d\n", ...array_map('intval', array_values($counts)));
} catch (Throwable $e) {
    fwrite(STDERR, 'Install failed: ' . $e->getMessage() . "\n");
    exit(1);
}
