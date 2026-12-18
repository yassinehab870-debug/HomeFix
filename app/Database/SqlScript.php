<?php

declare(strict_types=1);

namespace App\Database;

/**
 * Splits a .sql file into single statements so PDO can run them one by one.
 *
 * Understands '…', "…" and `…` literals (with backslash and doubled-quote escapes),
 * -- and # line comments, and block comments. Semicolons inside any of those
 * do not end a statement. DELIMITER blocks are not supported (none of our scripts use them).
 */
final class SqlScript
{
    /** @return string[] statements without the trailing semicolon, comments removed */
    public static function split(string $sql): array
    {
        $statements = [];
        $current = '';
        $length = strlen($sql);
        $i = 0;

        while ($i < $length) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            // Line comments: "-- " (MySQL requires whitespace after --) and "#".
            if (self::startsLineComment($sql, $i)) {
                $end = strpos($sql, "\n", $i);
                $i = $end === false ? $length : $end;
                continue;
            }

            // Block comments.
            if ($char === '/' && $next === '*') {
                $end = strpos($sql, '*/', $i + 2);
                $i = $end === false ? $length : $end + 2;
                $current .= ' ';
                continue;
            }

            // Quoted literals and identifiers are copied verbatim.
            if ($char === "'" || $char === '"' || $char === '`') {
                $end = self::endOfQuoted($sql, $i);
                $current .= substr($sql, $i, $end - $i + 1);
                $i = $end + 1;
                continue;
            }

            if ($char === ';') {
                self::push($statements, $current);
                $current = '';
                $i++;
                continue;
            }

            $current .= $char;
            $i++;
        }

        self::push($statements, $current);

        return $statements;
    }


    /** True when a "-- " or "#" line comment starts at $i. */
    private static function startsLineComment(string $sql, int $i): bool
    {
        if ($sql[$i] === '#') {
            return true;
        }
        $afterDashes = $i + 2;
        return substr($sql, $i, 2) === '--' && ($afterDashes >= strlen($sql) || ctype_space($sql[$afterDashes]));
    }

    /**
     * Position of the quote that closes the literal opened at $start (or the last position).
     * Backslash escapes count in '…' and "…"; a doubled quote is an escaped quote.
     */
    private static function endOfQuoted(string $sql, int $start): int
    {
        $quote = $sql[$start];
        $length = strlen($sql);
        $i = $start + 1;
        while ($i < $length) {
            if ($sql[$i] === '\\' && $quote !== '`') {
                $i += 2;
                continue;
            }
            if ($sql[$i] === $quote) {
                if ($i + 1 < $length && $sql[$i + 1] === $quote) {
                    $i += 2; // doubled quote = escaped quote
                    continue;
                }
                return $i;
            }
            $i++;
        }
        return $i;
    }
    /** @param string[] $statements */
    private static function push(array &$statements, string $statement): void
    {
        $statement = trim($statement);
        if ($statement !== '') {
            $statements[] = $statement;
        }
    }
}
