<?php

declare(strict_types=1);

/*
 * Live security smoke test against a running HomeFix (Checkpoint 8, SRS security cases).
 *
 *   php tools/security-smoke.php [base-url]      default http://localhost/HomeFix
 *
 * Uses the demo seed accounts and changes no business data. The only writes are a few
 * failed-login rows for throw-away e-mails and one probe file in uploads/requests/ that
 * is deleted again. Exit code 0 when every check passes.
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$base = rtrim($argv[1] ?? 'http://localhost/HomeFix', '/');
$failures = 0;
$jars = [];

/** @return array{status: int, location: ?string, body: string, headers: string} */
$http = static function (string $method, string $path, array $form = [], ?string $user = null) use ($base, &$jars): array {
    $jar = $jars[$user ?? 'guest'] ??= tempnam(sys_get_temp_dir(), 'hfjar');
    $curl = curl_init($base . $path);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => ['Referer: ' . $base . $path],
    ]);
    if ($method === 'POST') {
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($form));
    }
    $raw = (string) curl_exec($curl);
    $size = (int) curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    $result = [
        'status'   => (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE),
        'location' => curl_getinfo($curl, CURLINFO_REDIRECT_URL) ?: null,
        'headers'  => substr($raw, 0, $size),
        'body'     => substr($raw, $size),
    ];
    curl_close($curl);
    return $result;
};

$token = static function (string $html): string {
    return preg_match('/name="_csrf_token" value="([^"]+)"/', $html, $m) === 1 ? html_entity_decode($m[1]) : '';
};

$login = static function (string $role, string $email, string $password, ?string $as = null) use ($http, $token): array {
    $page = $http('GET', '/' . $role . '/login', [], $as ?? $email);
    return $http('POST', '/' . $role . '/login', [
        '_csrf_token' => $token($page['body']),
        'email'       => $email,
        'password'    => $password,
    ], $as ?? $email);
};

$check = static function (string $name, bool $ok, string $detail = '') use (&$failures): void {
    printf("%s  %s%s\n", $ok ? 'PASS' : 'FAIL', $name, $detail !== '' ? '  (' . $detail . ')' : '');
    if (!$ok) {
        $failures++;
    }
};

if ($http('GET', '/')['status'] !== 200) {
    fwrite(STDERR, "HomeFix is not reachable at {$base}. Start Apache and MySQL in the XAMPP Control Panel.\n");
    exit(2);
}

$pdo = Database::getInstance()->pdo();
$sara = 'sara.ahmed@example.com';
$omarRequest = (int) $pdo->query(
    "SELECT r.id FROM service_requests r JOIN users u ON u.id = r.customer_id
     WHERE u.email = 'omar.youssef@example.com' ORDER BY r.id LIMIT 1"
)->fetchColumn();

// 1. CSRF: a POST without the token is refused before any controller runs.
$r = $http('POST', '/customer/login', ['email' => $sara, 'password' => 'Demo@1234'], 'csrf-probe');
$check('POST without CSRF token is rejected', $r['status'] === 403, 'HTTP ' . $r['status']);

// 2. SQL injection in the login form does not sign anyone in.
$r = $login('customer', "' OR '1'='1' -- ", 'anything', 'sqli-probe');
$check('SQL injection in login e-mail fails', $r['status'] !== 302 || !str_contains((string) $r['location'], 'dashboard'), 'HTTP ' . $r['status']);
$r = $login('customer', $sara, "' OR '1'='1", 'sqli-probe-2');
$check('SQL injection in login password fails', $r['status'] !== 302 || !str_contains((string) $r['location'], 'dashboard'), 'HTTP ' . $r['status']);

// 3. Reflected XSS: the rejected e-mail is shown again, escaped.
$payload = '"><script>alert(1)</script>@x.io';
$login('customer', $payload, 'wrong', 'xss-probe');
$page = $http('GET', '/customer/login', [], 'xss-probe');
$check(
    'XSS payload in a form is escaped when shown again',
    !str_contains($page['body'], '<script>alert(1)</script>') && str_contains($page['body'], '&lt;script&gt;alert(1)&lt;/script&gt;')
);

// 4. Authentication and roles.
$r = $http('GET', '/customer/dashboard', [], 'guest');
$check('Guest is sent to the login page', $r['status'] === 302 && str_contains((string) $r['location'], '/customer/login'));
$r = $login('customer', $sara, 'Demo@1234', $sara);
$check('Demo customer can sign in', $r['status'] === 302 && str_contains((string) $r['location'], '/customer/dashboard'));
foreach (['/admin/dashboard', '/admin/audit-log', '/technician/jobs'] as $path) {
    $r = $http('GET', $path, [], $sara);
    $check("Customer cannot open {$path}", $r['status'] === 403, 'HTTP ' . $r['status']);
}

// 5. IDOR: another customer's request id gives 404, not the page.
if ($omarRequest > 0) {
    $r = $http('GET', '/customer/requests/' . $omarRequest, [], $sara);
    $check("Customer cannot open another customer's request #{$omarRequest}", $r['status'] === 404, 'HTTP ' . $r['status']);
    $r = $http('GET', '/customer/requests/' . $omarRequest . '/edit', [], $sara);
    $check("Customer cannot edit another customer's request #{$omarRequest}", $r['status'] === 404, 'HTTP ' . $r['status']);
}
$foreign = (int) $pdo->query("SELECT n.id FROM notifications n JOIN users u ON u.id = n.user_id WHERE u.email <> '{$sara}' LIMIT 1")->fetchColumn();
if ($foreign > 0) {
    $page = $http('GET', '/notifications', [], $sara);
    $r = $http('POST', '/notifications/' . $foreign . '/open', ['_csrf_token' => $token($page['body'])], $sara);
    $check("Customer cannot open someone else's notification #{$foreign}", $r['status'] === 404, 'HTTP ' . $r['status']);
}

// 6. Headers and blocked paths.
$home = $http('GET', '/', [], 'fresh-visitor');
$check('Content-Security-Policy sent', stripos($home['headers'], "Content-Security-Policy: default-src 'self'; script-src 'self'") !== false);
$check('X-Content-Type-Options: nosniff sent', stripos($home['headers'], 'X-Content-Type-Options: nosniff') !== false);
$check('Session cookie is HttpOnly + SameSite', (bool) preg_match('/Set-Cookie: HOMEFIXSESSID=[^\r\n]*HttpOnly[^\r\n]*SameSite=Lax/i', $home['headers']));
foreach (['/app/bootstrap.php', '/config/app.php', '/database/schema.sql', '/tools/style-check.php', '/composer.json', '/.env', '/storage/logs/'] as $path) {
    $r = $http('GET', $path);
    $check("{$path} is not served", in_array($r['status'], [403, 404], true), 'HTTP ' . $r['status']);
}

// 7. Uploads folder never executes PHP.
$probe = BASE_PATH . '/uploads/requests/smoke-' . bin2hex(random_bytes(4)) . '.php';
file_put_contents($probe, '<?php echo "EXECUTED";');
$r = $http('GET', '/uploads/requests/' . basename($probe));
unlink($probe);
$check('PHP planted in uploads/requests is not executed', !str_contains($r['body'], 'EXECUTED'), 'HTTP ' . $r['status']);

foreach ($jars as $jar) {
    @unlink($jar);
}
printf("\n%d check(s) failed.\n", $failures);
exit($failures === 0 ? 0 : 1);
