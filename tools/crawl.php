<?php

declare(strict_types=1);

/*
 * Signs in as each demo role and follows every internal GET link (Checkpoint 8, E_ALL check).
 * Any warning, notice or deprecation becomes an exception (app/bootstrap.php), so a clean
 * run means every reachable page renders with E_ALL and nothing new reaches the logs.
 *
 *   php tools/crawl.php [base-url]      default http://localhost/HomeFix
 *
 * Read-only: only GET requests after signing in (and the sign-in POSTs themselves).
 */

$base = rtrim($argv[1] ?? 'http://localhost/HomeFix', '/');
$basePath = (string) parse_url($base, PHP_URL_PATH);
$accounts = [
    'guest'      => null,
    'customer'   => ['customer', 'sara.ahmed@example.com', 'Demo@1234'],
    'technician' => ['technician', 'ahmed.hassan@example.com', 'Demo@1234'],
    'unverified' => ['technician', 'karim.adel@example.com', 'Demo@1234'],
    'admin'      => ['admin', 'admin@homefix.com', 'Admin@1234'],
];
$logs = [dirname(__DIR__) . '/storage/logs/php-error.log', dirname(__DIR__) . '/storage/logs/app.log'];
$logSizes = array_map(static fn (string $f): int => is_file($f) ? (int) filesize($f) : 0, $logs);
$problems = 0;
$total = 0;

$get = static function ($curl, string $url): array {
    curl_setopt_array($curl, [CURLOPT_URL => $url, CURLOPT_HTTPGET => true]);
    $body = (string) curl_exec($curl);
    return [(int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE), $body];
};

foreach ($accounts as $label => $account) {
    $jar = (string) tempnam(sys_get_temp_dir(), 'hfcrawl');
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
    ]);
    $start = '/';
    if ($account !== null) {
        [$role, $email, $password] = $account;
        [, $page] = $get($curl, $base . '/' . $role . '/login');
        preg_match('/name="_csrf_token" value="([^"]+)"/', $page, $m);
        curl_setopt_array($curl, [
            CURLOPT_URL        => $base . '/' . $role . '/login',
            CURLOPT_POST       => true,
            CURLOPT_POSTFIELDS => http_build_query(['_csrf_token' => html_entity_decode($m[1] ?? ''), 'email' => $email, 'password' => $password]),
        ]);
        curl_exec($curl);
        $start = '/' . $role . '/dashboard';
    }

    $queue = [$start];
    $seen = [];
    while ($queue !== [] && count($seen) < 200) {
        $path = array_shift($queue);
        if (isset($seen[$path])) {
            continue;
        }
        $seen[$path] = true;
        [$status, $body] = $get($curl, $base . $path);
        $total++;
        $bad = !in_array($status, [200, 302], true)
            || preg_match('/(Warning|Notice|Deprecated|Fatal error|Uncaught)\b.*? in .*? on line/i', $body) === 1;
        if ($bad) {
            $problems++;
            printf("FAIL  %-10s %d %s\n", $label, $status, $path);
        }
        if ($status !== 200) {
            continue;
        }
        preg_match_all('/href="([^"#]+)"/', $body, $links);
        foreach ($links[1] as $href) {
            $href = html_entity_decode($href);
            if (!str_starts_with($href, $basePath . '/') || preg_match('#\.(css|js|jpg|png|webp|svg|ico)(\?|$)#', $href)) {
                continue;
            }
            $relative = substr($href, strlen($basePath)) ?: '/';
            if (!isset($seen[$relative])) {
                $queue[] = $relative;
            }
        }
    }
    printf("%-10s %3d pages visited\n", $label, count($seen));
    curl_close($curl);
    @unlink($jar);
}

foreach ($logs as $i => $file) {
    $grown = (is_file($file) ? (int) filesize($file) : 0) - $logSizes[$i];
    if ($grown > 0) {
        $problems++;
        echo 'FAIL  ', basename($file), " grew during the crawl:\n", substr((string) file_get_contents($file), -$grown), "\n";
    }
}
printf("\n%d requests, %d problem(s).\n", $total, $problems);
exit($problems === 0 ? 0 : 1);
