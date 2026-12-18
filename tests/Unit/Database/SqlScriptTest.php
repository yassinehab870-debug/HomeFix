<?php

declare(strict_types=1);

namespace Tests\Unit\Database;

use App\Database\SqlScript;
use PHPUnit\Framework\TestCase;

final class SqlScriptTest extends TestCase
{
    public function testSplitsOnSemicolonsAndTrims(): void
    {
        self::assertSame(['SELECT 1', 'SELECT 2'], SqlScript::split("SELECT 1;\n  SELECT 2 ;\n"));
    }

    public function testLastStatementWithoutSemicolonIsKept(): void
    {
        self::assertSame(['SELECT 1', 'SELECT 2'], SqlScript::split('SELECT 1; SELECT 2'));
    }

    public function testRemovesLineAndBlockComments(): void
    {
        $sql = "-- header comment; with semicolon\n# hash comment;\nSELECT 1; /* block; comment */ SELECT 2; -- trailing\n";

        self::assertSame(['SELECT 1', 'SELECT 2'], SqlScript::split($sql));
    }

    public function testDoubleDashWithoutSpaceIsNotAComment(): void
    {
        self::assertSame(['SELECT 5--3'], SqlScript::split('SELECT 5--3;'));
    }

    public function testSemicolonsAndCommentMarkersInsideLiteralsAreKept(): void
    {
        $sql = "INSERT INTO t VALUES ('a;b', 'it''s -- not a comment', \"x;y\", 'back\\'slash;');SELECT `odd;name` FROM t";

        self::assertSame([
            "INSERT INTO t VALUES ('a;b', 'it''s -- not a comment', \"x;y\", 'back\\'slash;')",
            'SELECT `odd;name` FROM t',
        ], SqlScript::split($sql));
    }

    public function testBcryptHashesSurviveIntact(): void
    {
        $hash = '$2y$10$kK.RNmlP63pLKjOq34edjONpHqNYM6JO8wZrfyhrGF/GnIm2BdXu.';
        $statements = SqlScript::split("SET @pw = '{$hash}'; -- Admin@1234\n");

        self::assertSame(["SET @pw = '{$hash}'"], $statements);
    }

    public function testEmptyInputGivesNoStatements(): void
    {
        self::assertSame([], SqlScript::split(" ;\n-- only a comment\n;"));
    }

    public function testProjectSqlFilesSplitIntoStatements(): void
    {
        foreach (['schema.sql', 'seed.sql', 'migrations/001_phase1_to_phase2.sql', 'migrations/002_reference_data.sql'] as $file) {
            $statements = SqlScript::split((string) file_get_contents(BASE_PATH . '/database/' . $file));
            self::assertNotEmpty($statements, $file);
            foreach ($statements as $statement) {
                self::assertStringNotContainsString('-- ', $statement, "Comment left in {$file}");
            }
        }
    }
}
