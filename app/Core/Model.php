<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Base class for domain entities. Entities hold state in private properties with getters;
 * subclasses build themselves from a database row via fromRow().
 */
abstract class Model
{
    /** @param array<string, mixed> $row */
    abstract public static function fromRow(array $row): static;

    /** @return array<string, mixed> Plain data for views and persistence. */
    abstract public function toArray(): array;

    /** @param array<string, mixed> $row */
    protected static function intOrNull(array $row, string $key): ?int
    {
        return isset($row[$key]) && $row[$key] !== '' ? (int) $row[$key] : null;
    }

    /** @param array<string, mixed> $row */
    protected static function floatOrNull(array $row, string $key): ?float
    {
        return isset($row[$key]) && $row[$key] !== '' ? (float) $row[$key] : null;
    }

    /** @param array<string, mixed> $row */
    protected static function stringOrNull(array $row, string $key): ?string
    {
        return isset($row[$key]) ? (string) $row[$key] : null;
    }
}
