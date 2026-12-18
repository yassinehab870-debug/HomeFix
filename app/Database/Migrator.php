<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use RuntimeException;

/**
 * Applies database/schema.sql, database/migrations/*.sql (in name order, once each)
 * and optionally database/seed.sql to the database the PDO connection is using.
 *
 * Everything is additive: no script drops or empties a table. Applied migrations are
 * recorded in schema_migrations. Migration 001 copies Phase 1 accounts and is skipped
 * when the Phase 1 tables are not there (a fresh install).
 */
final class Migrator
{
    /** @var callable(string): void */
    private $log;

    public function __construct(private PDO $pdo, private string $databaseDir, ?callable $log = null)
    {
        $this->log = $log ?? static function (string $line): void {
        };
    }

    /** @return string[] names of the scripts that ran */
    public function run(bool $withSeed = false): array
    {
        $ran = [];

        $this->runFile($this->databaseDir . '/schema.sql');
        $ran[] = 'schema.sql';

        $applied = $this->appliedVersions();
        foreach ($this->migrationFiles() as $file) {
            $version = basename($file, '.sql');
            if (in_array($version, $applied, true)) {
                ($this->log)("skip   {$version} (already applied)");
                continue;
            }
            if (str_starts_with($version, '001_') && !$this->hasPhase1Tables()) {
                ($this->log)("skip   {$version} (no Phase 1 tables to copy)");
                continue;
            }
            $this->runFile($file);
            $ran[] = basename($file);
        }

        if ($withSeed) {
            $this->runFile($this->databaseDir . '/seed.sql');
            $ran[] = 'seed.sql';
        }

        return $ran;
    }

    public function runFile(string $path): void
    {
        if (!is_file($path)) {
            throw new RuntimeException("SQL file not found: {$path}");
        }

        $count = 0;
        foreach (SqlScript::split((string) file_get_contents($path)) as $statement) {
            // The installer has already selected the target database; these lines are only
            // there so the file can also be imported by hand in phpMyAdmin.
            if (preg_match('/^(CREATE\s+DATABASE|USE)\s/i', $statement) === 1) {
                continue;
            }
            try {
                $this->pdo->exec($statement);
            } catch (\PDOException $e) {
                throw new RuntimeException(
                    sprintf("%s failed on statement %d: %s\n%s", basename($path), $count + 1, $e->getMessage(), substr($statement, 0, 300)),
                    0,
                    $e
                );
            }
            $count++;
        }

        ($this->log)(sprintf('ran    %s (%d statements)', basename($path), $count));
    }

    /** @return string[] */
    public function migrationFiles(): array
    {
        $files = glob($this->databaseDir . '/migrations/*.sql') ?: [];
        sort($files, SORT_STRING);

        return $files;
    }

    /** @return string[] */
    public function appliedVersions(): array
    {
        if (!$this->hasTable('schema_migrations')) {
            return [];
        }

        return array_map('strval', $this->pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN));
    }

    public function hasPhase1Tables(): bool
    {
        return $this->hasTable('admins') && $this->hasTable('customers') && $this->hasTable('technicians');
    }

    public function hasTable(string $table): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        $statement->execute([$table]);

        return (int) $statement->fetchColumn() > 0;
    }
}
