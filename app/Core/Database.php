<?php

declare(strict_types=1);

namespace App\Core;

use LogicException;
use PDO;
use Throwable;

/**
 * Singleton PDO connection (design pattern: Singleton).
 *
 * One connection per request, exceptions mode, real prepared statements, utf8mb4.
 */
final class Database
{
    private static ?Database $instance = null;

    private function __construct(private PDO $pdo)
    {
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self(self::connect((array) Config::get('app.database', [])));
        }
        return self::$instance;
    }

    /** Inject a ready connection (integration tests use a throwaway MySQL database). Pass null to reset. */
    public static function setConnection(?PDO $pdo): void
    {
        self::$instance = $pdo === null ? null : new self($pdo);
    }

    /** @param array<string, mixed> $config */
    private static function connect(array $config): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'] ?? '127.0.0.1',
            (int) ($config['port'] ?? 3306),
            $config['name'] ?? 'homefix_db',
            $config['charset'] ?? 'utf8mb4'
        );
        return new PDO($dsn, (string) ($config['user'] ?? 'root'), (string) ($config['password'] ?? ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /**
     * Run $work inside one transaction; commit on success, roll back on any exception.
     * Nested calls join the outer transaction.
     *
     * @template T
     * @param callable(PDO): T $work
     * @return T
     */
    public function transaction(callable $work): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $work($this->pdo);
        }
        $this->pdo->beginTransaction();
        try {
            $result = $work($this->pdo);
            $this->pdo->commit();
            return $result;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function __clone()
    {
    }

    public function __wakeup(): void
    {
        throw new LogicException('Cannot unserialize a singleton.');
    }
}
