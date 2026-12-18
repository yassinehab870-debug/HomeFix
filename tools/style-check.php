<?php

declare(strict_types=1);

/*
 * PSR-12 / project style checker (no external dependency).
 *
 *   php tools/style-check.php            check app/, config/, database/, tests/, tools/, index.php
 *   php tools/style-check.php --strict   also fail on lines over 120 characters (PSR-12 soft limit)
 *
 * Pure PHP files: <?php + blank line + declare(strict_types=1), PSR-4 namespace = path,
 * one class per file, no closing tag. Every file: LF endings, no tabs, no trailing
 * whitespace, one final newline, lowercase true/false/null, `elseif`, a space after
 * control keywords, class/method braces on their own line, visibility on every member.
 * View templates (app/Views) are mixed HTML/PHP, so only the whitespace rules apply.
 */

$root = dirname(__DIR__);
$strict = in_array('--strict', $argv, true);
$targets = ['app', 'config', 'database', 'tests', 'tools', 'index.php', 'install.php'];
$psr4 = ['app/' => 'App\\', 'tests/' => 'Tests\\'];

$files = [];
foreach ($targets as $target) {
    $path = $root . '/' . $target;
    if (is_file($path)) {
        $files[] = $path;
    } elseif (is_dir($path)) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }
    }
}
sort($files);

$errors = [];
$warnings = [];
$add = static function (array &$list, string $file, int $line, string $message) use ($root): void {
    $list[] = sprintf('%s:%d  %s', str_replace('\\', '/', substr($file, strlen($root) + 1)), $line, $message);
};

foreach ($files as $file) {
    $relative = str_replace('\\', '/', substr($file, strlen($root) + 1));
    $code = (string) file_get_contents($file);
    $isView = str_starts_with($relative, 'app/Views/');
    $lines = explode("\n", $code);

    if (str_contains($code, "\r")) {
        $add($errors, $file, 1, 'CRLF line endings (use LF)');
    }
    if ($code !== '' && (!str_ends_with($code, "\n") || str_ends_with($code, "\n\n"))) {
        $add($errors, $file, count($lines), 'file must end with exactly one newline');
    }
    foreach ($lines as $i => $line) {
        $n = $i + 1;
        if (preg_match('/^\t| \t/', $line)) {
            $add($errors, $file, $n, 'tab indentation (use 4 spaces)');
        }
        if (preg_match('/[ \t]+$/', $line)) {
            $add($errors, $file, $n, 'trailing whitespace');
        }
        if (!$isView && mb_strlen($line) > 120) {
            $message = 'line is ' . mb_strlen($line) . ' characters (soft limit 120)';
            if ($strict) {
                $add($errors, $file, $n, $message);
            } else {
                $add($warnings, $file, $n, $message);
            }
        }
    }
    if ($isView) {
        continue;
    }

    // ----- pure PHP files -----
    if (!preg_match('/^<\?php\n\ndeclare\(strict_types=1\);\n/', $code)) {
        $add($errors, $file, 1, 'must start with "<?php", a blank line and declare(strict_types=1);');
    }
    if (preg_match('/\?>\s*$/', $code)) {
        $add($errors, $file, count($lines), 'closing ?> tag in a pure PHP file');
    }

    $tokens = token_get_all($code);
    $namespace = null;
    $classes = [];
    $depth = 0;
    $classDepths = [];
    $pendingClass = false;
    $line = 1;
    $count = count($tokens);
    for ($t = 0; $t < $count; $t++) {
        $token = $tokens[$t];
        if (is_array($token) && in_array($token[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true)) {
            $depth++; // "{$var}" inside a string; its "}" arrives as a plain token
            continue;
        }
        if (is_array($token)) {
            [$id, $text, $line] = $token;
            if ($id === T_NAMESPACE) {
                $name = '';
                for ($k = $t + 1; $k < $count && $tokens[$k] !== ';' && $tokens[$k] !== '{'; $k++) {
                    $name .= is_array($tokens[$k]) ? $tokens[$k][1] : $tokens[$k];
                }
                $namespace = trim($name);
            }
            if (in_array($id, [T_CLASS, T_INTERFACE, T_TRAIT], true)) {
                $prev = $t - 1;
                while ($prev >= 0 && is_array($tokens[$prev]) && $tokens[$prev][0] === T_WHITESPACE) {
                    $prev--;
                }
                $isAnonymous = $prev >= 0 && is_array($tokens[$prev]) && $tokens[$prev][0] === T_NEW;
                $isConstant = $prev >= 0 && is_array($tokens[$prev]) && $tokens[$prev][0] === T_DOUBLE_COLON;
                if (!$isAnonymous && !$isConstant) {
                    for ($k = $t + 1; $k < $count; $k++) {
                        if (is_array($tokens[$k]) && $tokens[$k][0] === T_STRING) {
                            $classes[] = [$tokens[$k][1], $line];
                            break;
                        }
                    }
                }
                if (!$isConstant) {
                    $pendingClass = true;
                }
            }
            if ($id === T_STRING && in_array(strtolower($text), ['true', 'false', 'null'], true) && $text !== strtolower($text)) {
                $add($errors, $file, $line, "use lowercase '" . strtolower($text) . "'");
            }
            if ($id === T_ELSE) {
                $next = $tokens[$t + 1] ?? null;
                $after = $tokens[$t + 2] ?? null;
                if (is_array($next) && $next[0] === T_WHITESPACE && is_array($after) && $after[0] === T_IF) {
                    $add($errors, $file, $line, "use 'elseif' instead of 'else if'");
                }
            }
            $before = $tokens[$t - 1] ?? null;
            $isName = is_array($before) && in_array($before[0], [T_OBJECT_OPERATOR, T_DOUBLE_COLON], true)
                || (is_array($before) && $before[0] === T_WHITESPACE && is_array($tokens[$t - 2] ?? null) && $tokens[$t - 2][0] === T_FUNCTION);
            $controls = [T_IF, T_ELSEIF, T_FOR, T_FOREACH, T_WHILE, T_SWITCH, T_CATCH, T_MATCH];
            if (!$isName && in_array($id, $controls, true) && ($tokens[$t + 1] ?? null) === '(') {
                $add($errors, $file, $line, 'one space after control keyword ' . strtolower($text));
            }
            // Members directly inside a class body need a visibility keyword.
            if ($classDepths !== [] && $depth === end($classDepths) + 1 && in_array($id, [T_FUNCTION, T_CONST, T_VAR], true)) {
                $hasVisibility = false;
                for ($k = $t - 1; $k >= 0; $k--) {
                    $prior = $tokens[$k];
                    if (is_array($prior) && in_array($prior[0], [T_WHITESPACE, T_STATIC, T_ABSTRACT, T_FINAL, T_COMMENT, T_DOC_COMMENT], true)) {
                        continue;
                    }
                    $hasVisibility = is_array($prior) && in_array($prior[0], [T_PUBLIC, T_PROTECTED, T_PRIVATE], true);
                    break;
                }
                if ($id === T_VAR || !$hasVisibility) {
                    $add($errors, $file, $line, 'class member ' . strtolower($text) . ' must declare its visibility');
                }
            }
            continue;
        }

        if ($token === '{') {
            $depth++;
            if ($pendingClass) {
                $classDepths[] = $depth - 1;
                $pendingClass = false;
            }
        } elseif ($token === '}') {
            $depth--;
            if ($classDepths !== [] && $depth === end($classDepths)) {
                array_pop($classDepths);
            }
        }
    }
    // Class and method opening braces on their own line (closures keep "{" on the same line).
    foreach ($lines as $i => $text) {
        if (preg_match('/^\s*(abstract |final )*(class|interface|trait) \w+.*\{\s*$/', $text)) {
            $add($errors, $file, $i + 1, 'class opening brace must be on the next line');
        }
        if (preg_match('/^\s*(public|protected|private)( static)? function \w+\s*\(.*\)(\s*:\s*[\w\\\\|?]+)?\s*\{\s*$/', $text)) {
            $add($errors, $file, $i + 1, 'method opening brace must be on the next line');
        }
    }

    if (count($classes) > 1) {
        $add($errors, $file, $classes[1][1], 'more than one class in a file');
    }
    foreach ($psr4 as $prefix => $baseNamespace) {
        if (str_starts_with($relative, $prefix) && $classes !== []) {
            $expectedNs = rtrim($baseNamespace . str_replace('/', '\\', dirname(substr($relative, strlen($prefix)))), '\\.');
            $expectedNs = preg_replace('/\\\\\.$/', '', $expectedNs);
            if ($namespace !== $expectedNs) {
                $add($errors, $file, 1, sprintf('namespace %s does not match path (expected %s)', $namespace ?? '(none)', $expectedNs));
            }
            if ($classes[0][0] . '.php' !== basename($relative)) {
                $add($errors, $file, $classes[0][1], sprintf('class %s must be in %s.php', $classes[0][0], $classes[0][0]));
            }
        }
    }
}

foreach ($warnings as $warning) {
    echo 'warning  ', $warning, PHP_EOL;
}
foreach ($errors as $error) {
    echo 'ERROR    ', $error, PHP_EOL;
}
printf("%d files checked: %d error(s), %d warning(s)%s", count($files), count($errors), count($warnings), PHP_EOL);
exit($errors === [] ? 0 : 1);
