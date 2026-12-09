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
            if (($char === '-' && $next === '-' && ($i + 2 >= $length || ctype_space($sql[$i + 2]))) || $char === '#') {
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
                $start = $i;
                $i++;
                while ($i < $length) {
                    if ($sql[$i] === '\\' && $char !== '`') {
                        $i += 2;
                        continue;
                    }
                    if ($sql[$i] === $char) {
                        if ($i + 1 < $length && $sql[$i + 1] === $char) {
                            $i += 2; // doubled quote = escaped quote
                            continue;
                        }
                        break;
                    }
                    $i++;
                }
                $current .= substr($sql, $start, $i - $start + 1);
                $i++;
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

    /** @param string[] $statements */
    private static function push(array &$statements, string $statement): void
    {
        $statement = trim($statement);
        if ($statement !== '') {
            $statements[] = $statement;
        }
    }
}
