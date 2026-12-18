<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Small text helpers shared by the services and factories.
 *
 * Refactoring (lecture 8, "duplicate code"): the same nullable() helper used to be copied into
 * six classes. It now lives here once and every caller uses Text::nullable().
 */
final class Text
{
    private function __construct()
    {
    }

    /** Trim a form value; an empty string becomes null (stored as SQL NULL). */
    public static function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }
}
