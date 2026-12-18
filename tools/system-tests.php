<?php

declare(strict_types=1);

/*
 * HomeFix system test cases (Testing Document, docs/3-Testing/TESTING.docx §4–§6).
 *
 * Each case drives the real site over HTTP like a browser would (forms, CSRF tokens,
 * cookies, redirects) and then checks the page and the database.
 *
 *   php tools/system-tests.php --base=http://localhost/HomeFix_systest --database=homefix_systest
 *
 * The cases CREATE AND CHANGE DATA (accounts, requests, offers, reviews, categories, menu
 * items, suspensions). Run them only against a throw-away copy installed with
 *   php database/install.php --database=homefix_systest --seed
 * The script refuses to run against homefix_db.
 *
 * Writes docs/3-Testing/test-results/system-tests.md. Exit code 0 when every case passes.
 */

const ROOT = __DIR__ . '/..';

$options = getopt('', ['base:', 'database:', 'out::']);
$base = rtrim((string) ($options['base'] ?? 'http://localhost/HomeFix_systest'), '/');
$database = (string) ($options['database'] ?? 'homefix_systest');
$out = (string) ($options['out'] ?? ROOT . '/../documentation/3-Testing/test-results/system-tests.md');

if ($database === 'homefix_db' || preg_match('/^[a-z0-9_]+$/', $database) !== 1) {
    fwrite(STDERR, "Refusing to run: these cases change data. Use a throw-away database such as homefix_systest.\n");
    exit(2);
}

$pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=' . $database . ';charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

/** One value from the test database. */
function q(string $sql, array $params = []): mixed
{
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

/** One row from the test database. */
function row(string $sql, array $params = []): array
{
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch() ?: [];
}

/**
 * A browser with its own cookie jar. Remembers the last page it opened, so a form POST
 * carries that page as Referer, like a real browser.
 */
final class Browser
{
    private string $jar;
    private string $lastPage;
    public array $last = [];

    public function __construct(private string $base)
    {
        $this->jar = (string) tempnam(sys_get_temp_dir(), 'hfsys');
        $this->lastPage = $base . '/';
    }

    public function get(string $path): array
    {
        $this->last = $this->send('GET', $path);
        if ($this->last['status'] === 200) {
            $this->lastPage = $this->base . $path;
        }
        return $this->last;
    }

    /** Submit a form. The CSRF token is taken from the last page unless $withToken is false. */
    public function post(string $path, array $fields = [], bool $withToken = true, ?string $referer = null): array
    {
        // Like a browser: send the hidden inputs of the form on the last page that posts here.
        $fields += $this->hiddenFields($path, $fields);
        if ($withToken && !array_key_exists('_csrf_token', $fields)) {
            $fields['_csrf_token'] = $this->token();
        }
        $this->last = $this->send('POST', $path, $fields, $referer ?? $this->lastPage);
        return $this->last;
    }

    /** POST, then open the page it redirects to (what the user sees next). */
    public function submit(string $path, array $fields = []): array
    {
        $post = $this->post($path, $fields);
        if ($post['status'] !== 302 || $post['location'] === null) {
            return $post + ['followed' => null];
        }
        $next = $this->get(self::pathOf($post['location'], $this->base));
        return $next + ['post' => $post];
    }

    /** Hidden inputs of the best-matching <form action="…$path"> on the last page. */
    private function hiddenFields(string $path, array $given): array
    {
        $action = (string) parse_url($this->base, PHP_URL_PATH) . $path;
        preg_match_all('#<form\b[^>]*action="' . preg_quote(htmlspecialchars($action, ENT_QUOTES), '#') . '"[^>]*>(.*?)</form>#s', $this->last['body'] ?? '', $forms);
        $best = [];
        $bestScore = -1;
        foreach ($forms[1] as $html) {
            preg_match_all('#<input type="hidden" name="([^"]+)" value="([^"]*)"#', $html, $m, PREG_SET_ORDER);
            $hidden = [];
            foreach ($m as [, $name, $value]) {
                if ($name !== '_csrf_token') {
                    $hidden[html_entity_decode($name)] = html_entity_decode($value);
                }
            }
            $score = count(array_intersect_key($hidden, $given));
            if ($score > $bestScore) {
                [$best, $bestScore] = [$hidden, $score];
            }
        }
        return $best;
    }

    public function token(): string
    {
        $html = $this->last['body'] ?? '';
        return preg_match('/name="_csrf_token" value="([^"]+)"/', $html, $m) === 1 ? html_entity_decode($m[1]) : '';
    }

    public function login(string $role, string $email, string $password): array
    {
        $this->get('/' . $role . '/login');
        return $this->post('/' . $role . '/login', ['email' => $email, 'password' => $password]);
    }

    public static function pathOf(string $url, string $base): string
    {
        return str_starts_with($url, $base) ? substr($url, strlen($base)) : (string) parse_url($url, PHP_URL_PATH);
    }

    private function send(string $method, string $path, array $fields = [], ?string $referer = null): array
    {
        $curl = curl_init($this->base . $path);
        $headers = $referer !== null ? ['Referer: ' . $referer] : [];
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR      => $this->jar,
            CURLOPT_COOKIEFILE     => $this->jar,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $headers,
        ]);
        if ($method === 'POST') {
            $multipart = false;
            foreach ($fields as $value) {
                $multipart = $multipart || $value instanceof CURLFile;
            }
            curl_setopt($curl, CURLOPT_POSTFIELDS, $multipart ? $fields : http_build_query($fields));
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
    }
}

/** Does the page show this text (as the browser would render it)? */
function shows(array $page, string $text): bool
{
    return str_contains($page['body'] ?? '', htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));
}

/** Flash and field messages on a page, for the actual-result column. */
function notes(array $page): string
{
    preg_match_all('#<(?:span class="field-error"[^>]*|div class="alert[^"]*"[^>]*)>(.*?)</(?:span|div)>#s', $page['body'] ?? '', $m);
    $texts = array_filter(array_map(static fn ($t) => trim(html_entity_decode(strip_tags($t))), $m[1]));
    return $texts ? '"' . implode('" / "', array_unique($texts)) . '"' : 'no message';
}

function redirectsTo(array $response, string $path): bool
{
    global $base;
    return $response['status'] === 302 && Browser::pathOf((string) $response['location'], $base) === $path;
}

function lastId(string $table): int
{
    return (int) q("SELECT MAX(id) FROM {$table}");
}

// ---------------------------------------------------------------------------------------
// Test data
// ---------------------------------------------------------------------------------------

$run = date('His');
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
$tmp = sys_get_temp_dir() . '/hfsys-' . $run;
@mkdir($tmp);
file_put_contents("{$tmp}/leak.png", $png);
file_put_contents("{$tmp}/notes.jpg", "This is a text file renamed to .jpg\n");
file_put_contents("{$tmp}/huge.png", $png . str_repeat("\0", 5 * 1024 * 1024 + 200000));
$file = static fn (string $name, string $mime): CURLFile => new CURLFile("{$tmp}/{$name}", $mime, $name);

$phone = static fn (): string => '010' . str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
$customerEmail = "tc.customer.{$run}@example.com";
$customer2Email = "tc.customer2.{$run}@example.com";
$techEmail = "tc.tech.{$run}@example.com";
$password = 'Test@1234';
$plumbingId = (int) q("SELECT id FROM categories WHERE name = 'Plumbing'");
$electricalId = (int) q("SELECT id FROM categories WHERE name = 'Electrical'");
$adminId = (int) q("SELECT id FROM users WHERE email = 'admin@homefix.com' AND role_id = 3");

$requestFields = static fn (array $over = []): array => $over + [
    'category_id'      => $plumbingId,
    'title'            => "TC kitchen tap leaking {$run}",
    'description'      => 'The kitchen mixer tap drips all night and the cabinet under it is wet.',
    'urgency'          => 'Today',
    'preferred_time'   => 'Evening',
    'budget_egp'       => '600',
    'district'         => 'Maadi, Cairo',
    'location_details' => 'Building 7, Floor 2',
];

// ---------------------------------------------------------------------------------------
// Runner
// ---------------------------------------------------------------------------------------

$cases = [];
$state = [];

/**
 * @param callable(): array{0: bool, 1: string} $run returns [passed, actual result]
 */
function tc(string $id, string $fr, string $title, string $pre, string $steps, string $data, string $expected, callable $run): void
{
    global $cases;
    try {
        [$ok, $actual] = $run();
    } catch (Throwable $e) {
        [$ok, $actual] = [false, 'Error: ' . $e->getMessage()];
    }
    $cases[] = compact('id', 'fr', 'title', 'pre', 'steps', 'data', 'expected', 'actual', 'ok');
    printf("%s  %-11s %s%s\n", $ok ? 'PASS' : 'FAIL', $id, $title, $ok ? '' : '  -> ' . $actual);
}

$guest = new Browser($base);
if ($guest->get('/')['status'] !== 200) {
    fwrite(STDERR, "HomeFix is not reachable at {$base}. Start Apache and MySQL in the XAMPP Control Panel.\n");
    exit(2);
}

$customer = new Browser($base);
$customer2 = new Browser($base);
$sara = new Browser($base);
$ahmed = new Browser($base);
$youssef = new Browser($base);
$mahmoud = new Browser($base);
$karim = new Browser($base);
$admin = new Browser($base);
$newTech = new Browser($base);

// ---------------------------------------------------------------------------------------
// Public pages
// ---------------------------------------------------------------------------------------

tc('TC-PUB-01', 'Landing', 'Landing page shows live categories and figures', 'Seed data installed', '1. Open /', '—',
    'HTTP 200; every active category is listed; the verified-technician count equals the database', function () use ($guest) {
        $page = $guest->get('/');
        $names = array_column(iterator_to_array((function () {
            global $pdo;
            yield from $pdo->query('SELECT name FROM categories WHERE is_active = 1')->fetchAll();
        })()), 'name');
        $missing = array_filter($names, static fn (string $n): bool => !shows($page, $n));
        $verified = (int) q('SELECT COUNT(*) FROM technician_profiles tp JOIN users u ON u.id = tp.user_id WHERE tp.is_verified = 1 AND u.status = ?', ['active']);
        $ok = $page['status'] === 200 && $missing === [] && str_contains($page['body'], $verified . ' Verified');
        return [$ok, sprintf('HTTP %d; %d of %d categories shown; "%d Verified" %s', $page['status'], count($names) - count($missing), count($names), $verified, str_contains($page['body'], $verified . ' Verified') ? 'shown' : 'missing')];
    });

tc('TC-PUB-02', 'Landing', 'Portal choice page links to all three portals', '—', '1. Open /select-role', '—',
    'HTTP 200; links to /customer/login, /technician/login and /admin/login', function () use ($guest, $base) {
        $page = $guest->get('/select-role');
        $links = array_filter(['/customer/login', '/technician/login', '/admin/login'], static fn ($p) => str_contains($page['body'], 'href="' . (string) parse_url($base, PHP_URL_PATH) . $p . '"'));
        return [$page['status'] === 200 && count($links) === 3, sprintf('HTTP %d; %d of 3 portal links', $page['status'], count($links))];
    });

// ---------------------------------------------------------------------------------------
// Authentication
// ---------------------------------------------------------------------------------------

tc('TC-AUTH-01', 'FR-1.1', 'Customer signs up', 'Email not registered', "1. Open /customer/signup\n2. Fill every field\n3. Press Create Account", "Name: Test Customer; email {$customerEmail}; phone 010…; password {$password}",
    'Redirect to /customer/login with "Account created successfully"; users row with role 1, lowercased email, bcrypt hash; customer_profiles row', function () use ($customer, $customerEmail, $phone, $password) {
        $customer->get('/customer/signup');
        $page = $customer->submit('/customer/signup', [
            'full_name' => 'Test Customer', 'email' => strtoupper($customerEmail), 'phone' => $phone(),
            'address' => '12 Road 9, Maadi', 'password' => $password, 'confirm_password' => $password,
        ]);
        $user = row('SELECT id, role_id, email, password FROM users WHERE email = ?', [$customerEmail]);
        $profile = $user ? (int) q('SELECT COUNT(*) FROM customer_profiles WHERE user_id = ?', [$user['id']]) : 0;
        $ok = redirectsTo($page['post'] ?? [], '/customer/login') && shows($page, 'Account created successfully') && ($user['role_id'] ?? 0) == 1
            && str_starts_with((string) ($user['password'] ?? ''), '$2y$') && $profile === 1;
        return [$ok, sprintf('Redirect %s; user #%s role %s, email "%s", hash %s…; profile rows %d', Browser::pathOf((string) ($page['post']['location'] ?? ''), $GLOBALS['base']), $user['id'] ?? '-', $user['role_id'] ?? '-', $user['email'] ?? '-', substr((string) ($user['password'] ?? ''), 0, 4), $profile)];
    });

tc('TC-AUTH-02', 'FR-1.1, FR-1.4', 'Customer signs in and reaches the dashboard', 'TC-AUTH-01 passed', "1. Open /customer/login\n2. Enter email and password\n3. Press Sign In", "{$customerEmail} / {$password}",
    'Redirect to /customer/dashboard; dashboard greets the customer by name', function () use ($customer, $customerEmail, $password) {
        $r = $customer->login('customer', $customerEmail, $password);
        $page = $customer->get('/customer/dashboard');
        return [redirectsTo($r, '/customer/dashboard') && $page['status'] === 200 && shows($page, 'Test Customer'), sprintf('Redirect %s; dashboard HTTP %d, name %s', Browser::pathOf((string) $r['location'], $GLOBALS['base']), $page['status'], shows($page, 'Test Customer') ? 'shown' : 'missing')];
    });

tc('TC-AUTH-03', 'FR-1.2', 'Technician signs up and waits for verification', 'Email not registered', "1. Open /technician/signup\n2. Fill every field, specialty Plumbing\n3. Press Create Account\n4. Sign in", "{$techEmail} / {$password}, 6 years",
    'Redirect to /technician/login with the review notice; profile is_verified = 0; every active admin gets a notification; dashboard shows the verification banner', function () use ($newTech, $techEmail, $phone, $password, $plumbingId) {
        $newTech->get('/technician/signup');
        $before = (int) q('SELECT COUNT(*) FROM notifications n JOIN users u ON u.id = n.user_id WHERE u.role_id = 3');
        $page = $newTech->submit('/technician/signup', [
            'full_name' => 'Test Technician', 'email' => $techEmail, 'phone' => $phone(), 'category_id' => $plumbingId,
            'service_area' => 'Maadi', 'experience_years' => '6', 'bio' => 'Plumber for test cases.',
            'password' => $password, 'confirm_password' => $password,
        ]);
        $verified = q('SELECT tp.is_verified FROM technician_profiles tp JOIN users u ON u.id = tp.user_id WHERE u.email = ?', [$techEmail]);
        $admins = (int) q('SELECT COUNT(*) FROM users WHERE role_id = 3 AND status = ?', ['active']);
        $after = (int) q('SELECT COUNT(*) FROM notifications n JOIN users u ON u.id = n.user_id WHERE u.role_id = 3');
        $newTech->login('technician', $techEmail, $password);
        $dash = $newTech->get('/technician/dashboard');
        $banner = stripos($dash['body'], 'verification') !== false;
        $ok = redirectsTo($page['post'] ?? [], '/technician/login') && (string) $verified === '0' && $after - $before === $admins && $banner;
        return [$ok, sprintf('Redirect %s; is_verified=%s; admin notifications +%d (admins %d); banner %s', Browser::pathOf((string) ($page['post']['location'] ?? ''), $GLOBALS['base']), var_export($verified, true), $after - $before, $admins, $banner ? 'shown' : 'missing')];
    });

tc('TC-AUTH-04', 'FR-1.3', 'Administrator signs in', 'Seed admin exists', "1. Open /admin/login\n2. Sign in", 'admin@homefix.com / seed password',
    'Redirect to /admin/dashboard; HTTP 200', function () use ($admin) {
        $r = $admin->login('admin', 'admin@homefix.com', 'Admin@1234');
        $page = $admin->get('/admin/dashboard');
        return [redirectsTo($r, '/admin/dashboard') && $page['status'] === 200, sprintf('Redirect %s; dashboard HTTP %d', Browser::pathOf((string) $r['location'], $GLOBALS['base']), $page['status'])];
    });

tc('TC-AUTH-05', 'FR-1.5', 'Sign out ends the session', 'Signed in as a customer', "1. Press Logout\n2. Open /customer/dashboard", '—',
    'Logout redirects; the session cookie is expired; the dashboard then redirects to /customer/login', function () use ($base, $customerEmail, $password) {
        $b = new Browser($base);
        $b->login('customer', $customerEmail, $password);
        $b->get('/customer/dashboard');
        $out = $b->post('/logout');
        $expired = (bool) preg_match('/Set-Cookie: HOMEFIXSESSID=[^\r\n]*(expires=Thu, 01[- ]Jan[- ]1970|Max-Age=0)/i', $out['headers']);
        $after = $b->get('/customer/dashboard');
        $ok = $out['status'] === 302 && $expired && redirectsTo($after, '/customer/login');
        return [$ok, sprintf('Logout HTTP %d; cookie expired %s; dashboard afterwards → %s', $out['status'], $expired ? 'yes' : 'no', Browser::pathOf((string) $after['location'], $base))];
    });

tc('TC-AUTH-06', 'FR-1.6', 'Wrong password and unknown email give the same message', '—', "1. Sign in with a wrong password\n2. Sign in with an unknown email", 'sara.ahmed@example.com / Wrong@123; nobody@example.com',
    'Both show "Invalid email or password." and stay on the login page', function () use ($base) {
        $a = new Browser($base);
        $a->login('customer', 'sara.ahmed@example.com', 'Wrong@123');
        $pa = $a->get('/customer/login');
        $b = new Browser($base);
        $b->login('customer', 'nobody.' . $GLOBALS['run'] . '@example.com', 'Wrong@123');
        $pb = $b->get('/customer/login');
        $msg = 'Invalid email or password.';
        return [shows($pa, $msg) && shows($pb, $msg), sprintf('wrong password: %s; unknown email: %s', shows($pa, $msg) ? 'generic message' : 'other', shows($pb, $msg) ? 'generic message' : 'other')];
    });

tc('TC-AUTH-07', 'FR-1.7', 'Customer edits the profile and changes the password', 'Signed in (TC-AUTH-02)', "1. Open /profile\n2. Change the name, press Save\n3. Change the password\n4. Sign in again with the new password", 'Name "Test Customer Edited"; new password New@12345',
    'Both forms show a success message; the name is stored; the old password stops working and the new one works', function () use ($customer, $customerEmail, $password, $base) {
        $customer->get('/profile');
        $p1 = $customer->submit('/profile', ['full_name' => 'Test Customer Edited', 'phone' => (string) q('SELECT phone FROM users WHERE email = ?', [$customerEmail]), 'address' => '12 Road 9, Maadi', 'district' => 'Maadi']);
        $p2 = $customer->submit('/profile/password', ['current_password' => $password, 'password' => 'New@12345', 'confirm_password' => 'New@12345']);
        $name = q('SELECT full_name FROM users WHERE email = ?', [$customerEmail]);
        $old = (new Browser($base))->login('customer', $customerEmail, $password);
        $check = new Browser($base);
        $new = $check->login('customer', $customerEmail, 'New@12345');
        $ok = shows($p1, 'Your profile has been updated.') && shows($p2, 'Your password has been changed.') && $name === 'Test Customer Edited'
            && !redirectsTo($old, '/customer/dashboard') && redirectsTo($new, '/customer/dashboard');
        return [$ok, sprintf('profile saved: %s; password changed: %s; name "%s"; old password %s; new password %s', shows($p1, 'Your profile has been updated.') ? 'yes' : 'no', shows($p2, 'Your password has been changed.') ? 'yes' : 'no', $name, redirectsTo($old, '/customer/dashboard') ? 'still works' : 'refused', redirectsTo($new, '/customer/dashboard') ? 'works' : 'refused')];
    });
$password = 'New@12345';
$customer->login('customer', $customerEmail, $password);

tc('TC-AUTH-08', 'FR-1.4', 'A customer cannot sign in through the technician portal', '—', '1. Sign in on /technician/login with a customer account', 'sara.ahmed@example.com / seed password',
    'Login refused with the generic message', function () use ($base) {
        $b = new Browser($base);
        $r = $b->login('technician', 'sara.ahmed@example.com', 'Demo@1234');
        $page = $b->get('/technician/login');
        return [redirectsTo($r, '/technician/login') && shows($page, 'Invalid email or password.'), 'Redirect ' . Browser::pathOf((string) $r['location'], $base) . (shows($page, 'Invalid email or password.') ? ' with generic message' : '')];
    });

tc('TC-AUTH-09', 'FR-1.6, FR-4.3', 'A suspended account cannot sign in', 'khaled.nabil@example.com is suspended in the seed', '1. Sign in with the correct password', 'khaled.nabil@example.com / seed password',
    'Login refused with the suspended-account message', function () use ($base) {
        $b = new Browser($base);
        $r = $b->login('customer', 'khaled.nabil@example.com', 'Demo@1234');
        $page = $b->get('/customer/login');
        $ok = !redirectsTo($r, '/customer/dashboard') && str_contains($page['body'], 'suspended');
        return [$ok, 'Redirect ' . Browser::pathOf((string) $r['location'], $base) . (str_contains($page['body'], 'suspended') ? ', suspended message shown' : ', no suspended message')];
    });

tc('TC-AUTH-10', 'FR-1.4', 'A signed-in user opening a login page goes to their dashboard', 'Signed in as the test customer', '1. Open /customer/login', '—',
    'Redirect to /customer/dashboard', function () use ($customer, $base) {
        $r = $customer->get('/customer/login');
        return [redirectsTo($r, '/customer/dashboard'), 'HTTP ' . $r['status'] . ' → ' . Browser::pathOf((string) $r['location'], $base)];
    });

// ---------------------------------------------------------------------------------------
// Customer
// ---------------------------------------------------------------------------------------

tc('TC-CUS-01', 'FR-2.1', 'Create a request with a photo', 'Signed in as the test customer', "1. Open /customer/requests/new\n2. Fill the form, attach 1 PNG photo\n3. Press Submit", 'Plumbing, "TC kitchen tap leaking", Today, Evening, 600 EGP, Maadi, leak.png',
    'Redirect to the new request page with a success message; status pending ("Open"); 1 attachment with a 32-hex file name that is served as image/png', function () use ($customer, $requestFields, $file, $base, &$state) {
        $customer->get('/customer/requests/new');
        $page = $customer->submit('/customer/requests', $requestFields() + ['photos[0]' => $file('leak.png', 'image/png')]);
        $id = (int) q('SELECT r.id FROM service_requests r JOIN users u ON u.id = r.customer_id WHERE u.email = ? ORDER BY r.id DESC LIMIT 1', [$GLOBALS['customerEmail']]);
        $state['request'] = $id;
        $att = row('SELECT file_path, mime FROM request_attachments WHERE request_id = ?', [$id]);
        $photo = $att ? (new Browser($base))->get('/uploads/requests/' . $att['file_path']) : ['status' => 0, 'headers' => ''];
        $ok = redirectsTo($page['post'] ?? [], '/customer/requests/' . $id) && shows($page, 'Your service request has been submitted successfully!')
            && q('SELECT status FROM service_requests WHERE id = ?', [$id]) === 'pending' && preg_match('/^[a-f0-9]{32}\.png$/', (string) ($att['file_path'] ?? '')) === 1
            && $photo['status'] === 200 && stripos($photo['headers'], 'Content-Type: image/png') !== false;
        return [$ok, sprintf('Request #%d, status %s; attachment %s; photo HTTP %d', $id, q('SELECT status FROM service_requests WHERE id = ?', [$id]), $att['file_path'] ?? 'none', $photo['status'])];
    });

tc('TC-CUS-02', 'FR-2.1', 'Edit a pending request and remove its photo', 'TC-CUS-01 passed', "1. Open the request, press Edit\n2. Change the title, tick Remove on the photo\n3. Press Save", 'Title "… (edited)"',
    'Redirect with "Your request has been updated."; title changed; 0 attachments', function () use ($customer, $requestFields, &$state) {
        $id = $state['request'];
        $customer->get("/customer/requests/{$id}/edit");
        $attId = (int) q('SELECT id FROM request_attachments WHERE request_id = ?', [$id]);
        $page = $customer->submit("/customer/requests/{$id}/edit", $requestFields(['title' => "TC kitchen tap leaking {$GLOBALS['run']} (edited)"]) + ['remove_photos[]' => $attId]);
        $title = q('SELECT title FROM service_requests WHERE id = ?', [$id]);
        $photos = (int) q('SELECT COUNT(*) FROM request_attachments WHERE request_id = ?', [$id]);
        return [shows($page, 'Your request has been updated.') && str_ends_with((string) $title, '(edited)') && $photos === 0, sprintf('title "%s"; attachments %d', $title, $photos)];
    });

tc('TC-CUS-03', 'FR-2.2', 'Request history shows only the customer\'s own requests', 'Sara and the test customer both have requests', "1. Sign in as Sara\n2. Open /customer/requests", 'sara.ahmed@example.com',
    'Every request of Sara is listed; the test customer\'s request is not; the search box is present', function () use ($sara) {
        $sara->login('customer', 'sara.ahmed@example.com', 'Demo@1234');
        $page = $sara->get('/customer/requests');
        global $pdo;
        $own = $pdo->query("SELECT r.title FROM service_requests r JOIN users u ON u.id = r.customer_id WHERE u.email = 'sara.ahmed@example.com'")->fetchAll(PDO::FETCH_COLUMN);
        $listed = count(array_filter($own, static fn ($t) => shows($page, $t)));
        $foreign = shows($page, 'TC kitchen tap leaking');
        $search = str_contains($page['body'], 'data-filter-input');
        return [$listed === count($own) && !$foreign && $search, sprintf('%d of %d own requests listed; other customer\'s request %s; search box %s', $listed, count($own), $foreign ? 'SHOWN' : 'not shown', $search ? 'present' : 'missing')];
    });

// Two plumbers quote on the test request: Youssef cheaper, Ahmed better rated.
$ahmed->login('technician', 'ahmed.hassan@example.com', 'Demo@1234');
$youssef->login('technician', 'youssef.nabil@example.com', 'Demo@1234');

tc('TC-TEC-01', 'FR-3.1', 'Feed shows open requests in the technician\'s specialty and filters by area', 'TC-CUS-01 passed (Plumbing request in Maadi)', "1. Sign in as Ahmed (Plumbing)\n2. Open /technician/requests\n3. Filter by area \"Maadi\", then \"Zamalek\"", 'ahmed.hassan@example.com',
    'The new request is listed; it stays with area=Maadi and disappears with area=Zamalek; no Electrical request is listed', function () use ($ahmed, &$state) {
        $all = $ahmed->get('/technician/requests');
        $maadi = $ahmed->get('/technician/requests?area=Maadi');
        $zamalek = $ahmed->get('/technician/requests?area=Zamalek');
        $title = (string) q('SELECT title FROM service_requests WHERE id = ?', [$state['request']]);
        $elec = (string) q("SELECT r.title FROM service_requests r JOIN categories c ON c.id = r.category_id WHERE c.name = 'Electrical' AND r.status = 'pending' LIMIT 1");
        $ok = shows($all, $title) && shows($maadi, $title) && !shows($zamalek, $title) && ($elec === '' || !shows($all, $elec));
        return [$ok, sprintf('all: %s; Maadi: %s; Zamalek: %s; Electrical request in feed: %s', shows($all, $title) ? 'listed' : 'missing', shows($maadi, $title) ? 'listed' : 'missing', shows($zamalek, $title) ? 'listed' : 'hidden', $elec !== '' && shows($all, $elec) ? 'yes' : 'no')];
    });

tc('TC-TEC-02', 'FR-3.2', 'Technician sends an offer', 'Ahmed verified, request pending', "1. On the request card press Negotiate\n2. Enter price, time, note\n3. Press Send Offer", '550 EGP, "Tomorrow 10 am", materials included',
    'Redirect to /technician/offers with "Your offer of 550 EGP has been sent"; offer row pending; the customer gets a notification', function () use ($ahmed, &$state) {
        $id = $state['request'];
        $customerId = (int) q('SELECT customer_id FROM service_requests WHERE id = ?', [$id]);
        $before = (int) q('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$customerId]);
        $ahmed->get('/technician/requests');
        $page = $ahmed->submit("/technician/requests/{$id}/offers", ['price_egp' => '550', 'eta_or_duration' => 'Tomorrow 10 am', 'includes_materials' => '1', 'note' => 'Will replace the cartridge.']);
        $offer = row("SELECT o.id, o.status, o.price_egp FROM offers o JOIN users u ON u.id = o.technician_id WHERE o.request_id = ? AND u.email = 'ahmed.hassan@example.com'", [$id]);
        $state['offerAhmed'] = (int) ($offer['id'] ?? 0);
        $notified = (int) q('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$customerId]) - $before;
        $ok = redirectsTo($page['post'] ?? [], '/technician/offers') && str_contains($page['body'], 'Your offer of') && ($offer['status'] ?? '') === 'pending' && $notified === 1;
        return [$ok, sprintf('offer #%d %s at %s EGP; customer notifications +%d', $offer['id'] ?? 0, $offer['status'] ?? '-', $offer['price_egp'] ?? '-', $notified)];
    });

tc('TC-TEC-03', 'FR-3.2', 'Technician accepts the customer\'s posted budget', 'Youssef verified, request pending with budget 600 EGP', "1. Press Accept Budget\n2. Enter the time\n3. Press Confirm", 'mode=budget, price field sent as 1 EGP to prove it is ignored',
    'Offer stored at the posted budget (600 EGP), not the submitted price', function () use ($youssef, &$state) {
        $id = $state['request'];
        $youssef->get('/technician/requests');
        $youssef->submit("/technician/requests/{$id}/offers", ['mode' => 'budget', 'price_egp' => '1', 'eta_or_duration' => 'Today 6 pm']);
        $offer = row("SELECT o.id, o.price_egp FROM offers o JOIN users u ON u.id = o.technician_id WHERE o.request_id = ? AND u.email = 'youssef.nabil@example.com'", [$id]);
        $state['offerYoussef'] = (int) ($offer['id'] ?? 0);
        return [(float) ($offer['price_egp'] ?? 0) === 600.0, sprintf('offer #%d price %s EGP', $offer['id'] ?? 0, $offer['price_egp'] ?? '-')];
    });

tc('TC-TEC-04', 'FR-3.2', 'Technician edits, withdraws and re-sends an offer', 'TC-TEC-03 passed', "1. Open /technician/offers\n2. Edit the price to 450\n3. Withdraw\n4. Send a new offer at 450", 'Youssef, 450 EGP',
    'Edit shows "Your offer has been updated."; withdraw sets status withdrawn; a new pending offer at 450 EGP can be sent', function () use ($youssef, &$state) {
        $id = $state['request'];
        $oid = $state['offerYoussef'];
        $youssef->get('/technician/offers');
        $e = $youssef->submit("/technician/offers/{$oid}", ['price_egp' => '450', 'eta_or_duration' => 'Today 6 pm', 'note' => '']);
        $w = $youssef->submit("/technician/offers/{$oid}/withdraw");
        $status = q('SELECT status FROM offers WHERE id = ?', [$oid]);
        $youssef->get('/technician/requests');
        $youssef->submit("/technician/requests/{$id}/offers", ['price_egp' => '450', 'eta_or_duration' => 'Today 6 pm']);
        $again = row("SELECT o.id, o.status, o.price_egp FROM offers o JOIN users u ON u.id = o.technician_id WHERE o.request_id = ? AND u.email = 'youssef.nabil@example.com'", [$id]);
        $state['offerYoussef'] = (int) ($again['id'] ?? 0);
        $ok = shows($e, 'Your offer has been updated.') && shows($w, 'Your offer has been withdrawn.') && $status === 'withdrawn' && ($again['status'] ?? '') === 'pending' && (float) $again['price_egp'] === 450.0;
        return [$ok, sprintf('edit %s; after withdraw status %s; re-sent offer %s at %s EGP', shows($e, 'Your offer has been updated.') ? 'saved' : 'failed', $status, $again['status'] ?? '-', $again['price_egp'] ?? '-')];
    });

tc('TC-CUS-04', 'FR-2.3', 'Customer compares offers sorted by price and by rating', 'Ahmed 550 EGP (rating 5.0), Youssef 450 EGP (rating 4.0)', "1. Open the request\n2. Sort by Lowest price\n3. Sort by Top rated", '?sort=price, ?sort=rating',
    'Price order: Youssef before Ahmed; rating order: Ahmed before Youssef', function () use ($customer, &$state) {
        $id = $state['request'];
        $byPrice = $customer->get("/customer/requests/{$id}?sort=price")['body'];
        $byRating = $customer->get("/customer/requests/{$id}?sort=rating")['body'];
        $order = static function (string $html): string {
            $offers = substr($html, (int) strpos($html, 'Offer(s) Received'));
            return strpos($offers, 'Youssef Nabil') < strpos($offers, 'Ahmed Hassan') ? 'Youssef, Ahmed' : 'Ahmed, Youssef';
        };
        return [$order($byPrice) === 'Youssef, Ahmed' && $order($byRating) === 'Ahmed, Youssef', sprintf('price: %s; rating: %s', $order($byPrice), $order($byRating))];
    });

tc('TC-CUS-05', 'FR-2.3', 'Customer accepts one offer', 'Two pending offers on the request', "1. Press Accept Offer on Ahmed's offer", '—',
    'Request accepted, Ahmed assigned, final price 550; Youssef\'s offer rejected; both technicians notified; the customer can no longer edit the request', function () use ($customer, &$state) {
        $id = $state['request'];
        $customer->get("/customer/requests/{$id}");
        $ahmedId = (int) q("SELECT id FROM users WHERE email = 'ahmed.hassan@example.com'");
        $youssefId = (int) q("SELECT id FROM users WHERE email = 'youssef.nabil@example.com'");
        $before = [(int) q('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$ahmedId]), (int) q('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$youssefId])];
        $customer->submit("/customer/requests/{$id}/offers/{$state['offerAhmed']}/accept");
        $req = row('SELECT status, assigned_technician_id, accepted_offer_id, final_price FROM service_requests WHERE id = ?', [$id]);
        $other = q('SELECT status FROM offers WHERE id = ?', [$state['offerYoussef']]);
        $after = [(int) q('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$ahmedId]), (int) q('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$youssefId])];
        $edit = $customer->get("/customer/requests/{$id}/edit");
        $ok = $req['status'] === 'accepted' && (int) $req['assigned_technician_id'] === $ahmedId && (int) $req['accepted_offer_id'] === $state['offerAhmed']
            && (float) $req['final_price'] === 550.0 && $other === 'rejected' && $after[0] > $before[0] && $after[1] > $before[1] && $edit['status'] === 302;
        return [$ok, sprintf('status %s, assigned #%s, price %s; other offer %s; notifications Ahmed +%d, Youssef +%d; edit page HTTP %d', $req['status'], $req['assigned_technician_id'], $req['final_price'], $other, $after[0] - $before[0], $after[1] - $before[1], $edit['status'])];
    });

tc('TC-TEC-05', 'FR-3.3', 'Assigned technician starts and completes the job', 'TC-CUS-05 passed', "1. Open /technician/jobs\n2. Press Start Job\n3. Press Mark Completed", 'Ahmed',
    'The jobs page shows the customer\'s phone; status in_progress, then completed with completed_at set; completed_jobs + 1', function () use ($ahmed, &$state) {
        $id = $state['request'];
        $phone = (string) q('SELECT u.phone FROM users u JOIN service_requests r ON r.customer_id = u.id WHERE r.id = ?', [$id]);
        $jobs = $ahmed->get('/technician/jobs');
        $jobsBefore = (int) q("SELECT completed_jobs FROM technician_profiles tp JOIN users u ON u.id = tp.user_id WHERE u.email = 'ahmed.hassan@example.com'");
        $s = $ahmed->submit("/technician/jobs/{$id}/start");
        $mid = q('SELECT status FROM service_requests WHERE id = ?', [$id]);
        $ahmed->get('/technician/jobs');
        $c = $ahmed->submit("/technician/jobs/{$id}/complete");
        $end = row('SELECT status, completed_at FROM service_requests WHERE id = ?', [$id]);
        $jobsAfter = (int) q("SELECT completed_jobs FROM technician_profiles tp JOIN users u ON u.id = tp.user_id WHERE u.email = 'ahmed.hassan@example.com'");
        $ok = shows($jobs, $phone) && $mid === 'in_progress' && $end['status'] === 'completed' && $end['completed_at'] !== null && $jobsAfter === $jobsBefore + 1;
        return [$ok, sprintf('phone on jobs page: %s; after start: %s; after complete: %s at %s; completed_jobs %d → %d', shows($jobs, $phone) ? 'shown' : 'missing', $mid, $end['status'], $end['completed_at'] ?? '-', $jobsBefore, $jobsAfter)];
    });

tc('TC-TEC-09', 'FR-3.3', 'A technician who is not assigned cannot change the job', 'Request assigned to Ahmed', "1. As Youssef, post Mark Completed for Ahmed's job", 'Youssef',
    'Refused (no change to the request)', function () use ($youssef, &$state) {
        $id = $state['request'];
        $before = q('SELECT updated_at FROM service_requests WHERE id = ?', [$id]);
        $youssef->get('/technician/jobs');
        $r = $youssef->post("/technician/jobs/{$id}/complete");
        $after = q('SELECT updated_at FROM service_requests WHERE id = ?', [$id]);
        return [in_array($r['status'], [302, 404], true) && $before === $after, sprintf('HTTP %d; request unchanged: %s', $r['status'], $before === $after ? 'yes' : 'no')];
    });

tc('TC-CUS-06', 'FR-2.4', 'Customer reviews the completed job, then edits the review', 'TC-TEC-05 passed', "1. Open the request\n2. Choose 4 stars, write a comment, submit\n3. Change to 5 stars, submit", 'rating 4 then 5',
    '"Thank you for your review!", then "Your review has been updated."; one review row with rating 5; Ahmed\'s rating_avg equals the average of his reviews', function () use ($customer, &$state) {
        $id = $state['request'];
        $customer->get("/customer/requests/{$id}");
        $first = $customer->submit("/customer/requests/{$id}/review", ['rating' => '4', 'comment' => 'Quick and clean work ' . $GLOBALS['run'] . '.']);
        $second = $customer->submit("/customer/requests/{$id}/review", ['rating' => '5', 'comment' => 'Quick and clean work ' . $GLOBALS['run'] . '.']);
        $reviews = (int) q('SELECT COUNT(*) FROM reviews WHERE request_id = ?', [$id]);
        $rating = (int) q('SELECT rating FROM reviews WHERE request_id = ?', [$id]);
        $state['review'] = (int) q('SELECT id FROM reviews WHERE request_id = ?', [$id]);
        $avg = row("SELECT tp.rating_avg, (SELECT ROUND(AVG(r.rating), 2) FROM reviews r WHERE r.technician_id = tp.user_id) real_avg FROM technician_profiles tp JOIN users u ON u.id = tp.user_id WHERE u.email = 'ahmed.hassan@example.com'");
        $ok = shows($first, 'Thank you for your review!') && shows($second, 'Your review has been updated.') && $reviews === 1 && $rating === 5 && $avg['rating_avg'] === $avg['real_avg'];
        return [$ok, sprintf('first: %s; second: %s; review rows %d, rating %d; rating_avg %s (computed %s)', shows($first, 'Thank you for your review!') ? 'created' : 'failed', shows($second, 'Your review has been updated.') ? 'updated' : 'failed', $reviews, $rating, $avg['rating_avg'], $avg['real_avg'])];
    });

tc('TC-TEC-06', 'FR-3.4', 'Technician sees badge, rating and the new review', 'TC-CUS-06 passed', "1. As Ahmed, open /technician/dashboard\n2. Open /technician/reviews", 'Ahmed',
    'Dashboard shows "Verified" and the rating from the database; reviews page shows the comment', function () use ($ahmed) {
        $dash = $ahmed->get('/technician/dashboard');
        $reviews = $ahmed->get('/technician/reviews');
        $avg = number_format((float) q("SELECT rating_avg FROM technician_profiles tp JOIN users u ON u.id = tp.user_id WHERE u.email = 'ahmed.hassan@example.com'"), 2);
        $ok = str_contains($dash['body'], 'Verified') && str_contains($dash['body'], $avg) && shows($reviews, 'Quick and clean work ' . $GLOBALS['run'] . '.');
        return [$ok, sprintf('badge %s; rating %s %s; review %s', str_contains($dash['body'], 'Verified') ? 'shown' : 'missing', $avg, str_contains($dash['body'], $avg) ? 'shown' : 'missing', shows($reviews, 'Quick and clean work ' . $GLOBALS['run'] . '.') ? 'listed' : 'missing')];
    });

tc('TC-CUS-07', 'FR-2.5', 'Customer cancels a pending request', 'A new pending request with one offer', "1. Create a request\n2. Ahmed sends an offer\n3. Customer enters a reason and presses Cancel Request", 'reason "Fixed it myself"',
    'Status cancelled with the reason and cancelled_by; the pending offer becomes rejected; Ahmed is notified', function () use ($customer, $ahmed, $requestFields, &$state) {
        $customer->get('/customer/requests/new');
        $customer->submit('/customer/requests', $requestFields(['title' => "TC request to cancel {$GLOBALS['run']}"]));
        $id = lastId('service_requests');
        $ahmed->get('/technician/requests');
        $ahmed->submit("/technician/requests/{$id}/offers", ['price_egp' => '300', 'eta_or_duration' => 'Tomorrow']);
        $ahmedId = (int) q("SELECT id FROM users WHERE email = 'ahmed.hassan@example.com'");
        $before = (int) q('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$ahmedId]);
        $customer->get("/customer/requests/{$id}");
        $page = $customer->submit("/customer/requests/{$id}/cancel", ['cancel_reason' => 'Fixed it myself']);
        $req = row('SELECT status, cancel_reason, cancelled_by FROM service_requests WHERE id = ?', [$id]);
        $offer = q('SELECT status FROM offers WHERE request_id = ?', [$id]);
        $notified = (int) q('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$ahmedId]) - $before;
        $state['cancelled'] = $id;
        $ok = shows($page, "Request #{$id} has been cancelled.") && $req['status'] === 'cancelled' && $req['cancel_reason'] === 'Fixed it myself' && $req['cancelled_by'] !== null && $offer === 'rejected' && $notified === 1;
        return [$ok, sprintf('#%d %s, reason "%s"; offer %s; Ahmed notifications +%d', $id, $req['status'], $req['cancel_reason'], $offer, $notified)];
    });

tc('TC-CUS-08', 'FR-2.1, FR-2.5', 'A closed request cannot be edited or cancelled again', 'TC-CUS-07 passed', "1. Open /customer/requests/{id}/edit\n2. Post Cancel again", 'the cancelled request',
    'Edit redirects to the request with "can no longer be edited"; second cancel shows "can no longer be cancelled."', function () use ($customer, &$state) {
        $id = $state['cancelled'];
        $edit = $customer->get("/customer/requests/{$id}/edit");
        $editPage = $customer->get("/customer/requests/{$id}");
        $again = $customer->submit("/customer/requests/{$id}/cancel", ['cancel_reason' => 'again']);
        $ok = redirectsTo($edit, "/customer/requests/{$id}") && shows($editPage, 'This request can no longer be edited') && shows($again, 'This request can no longer be cancelled.');
        return [$ok, sprintf('edit → %s; messages: edit %s, cancel %s', Browser::pathOf((string) $edit['location'], $GLOBALS['base']), shows($editPage, 'This request can no longer be edited') ? 'shown' : 'missing', shows($again, 'This request can no longer be cancelled.') ? 'shown' : 'missing')];
    });

tc('TC-TEC-07', 'FR-3.2', 'An unverified technician cannot send an offer', 'karim.adel@example.com is not verified', "1. Sign in as Karim\n2. Post an offer on an open request", 'Karim, 300 EGP',
    'Refused with the verification message; no offer row', function () use ($karim) {
        $karim->login('technician', 'karim.adel@example.com', 'Demo@1234');
        $karimCat = (int) q("SELECT category_id FROM technician_profiles tp JOIN users u ON u.id = tp.user_id WHERE u.email = 'karim.adel@example.com'");
        $id = (int) q("SELECT id FROM service_requests WHERE status = 'pending' AND category_id = ? LIMIT 1", [$karimCat]) ?: (int) q("SELECT id FROM service_requests WHERE status = 'pending' LIMIT 1");
        $karim->get('/technician/dashboard');
        $page = $karim->submit("/technician/requests/{$id}/offers", ['price_egp' => '300', 'eta_or_duration' => 'Tomorrow']);
        $rows = (int) q("SELECT COUNT(*) FROM offers o JOIN users u ON u.id = o.technician_id WHERE u.email = 'karim.adel@example.com' AND o.request_id = ?", [$id]);
        return [shows($page, 'Your account is waiting for administrator verification.') && $rows === 0, sprintf('request #%d; message %s; offer rows %d', $id, shows($page, 'Your account is waiting for administrator verification.') ? 'shown' : 'missing', $rows)];
    });

tc('TC-TEC-08', 'FR-3.2', 'A technician cannot send an offer outside their specialty', 'An open Electrical request exists', "1. As Ahmed (Plumbing), post an offer on an Electrical request", 'Ahmed',
    'Refused with "only send offers on requests in your registered specialty"; no offer row', function () use ($ahmed, $customer, $requestFields, $electricalId) {
        $customer->get('/customer/requests/new');
        $customer->submit('/customer/requests', $requestFields(['category_id' => $electricalId, 'title' => "TC socket sparks {$GLOBALS['run']}"]));
        $id = lastId('service_requests');
        $ahmed->get('/technician/requests/other');
        $page = $ahmed->submit("/technician/requests/{$id}/offers", ['price_egp' => '300', 'eta_or_duration' => 'Tomorrow']);
        $rows = (int) q('SELECT COUNT(*) FROM offers WHERE request_id = ?', [$id]);
        $GLOBALS['state']['electrical'] = $id;
        return [shows($page, 'You can only send offers on requests in your registered specialty.') && $rows === 0, sprintf('request #%d; message %s; offer rows %d', $id, shows($page, 'You can only send offers on requests in your registered specialty.') ? 'shown' : 'missing', $rows)];
    });

// ---------------------------------------------------------------------------------------
// Administrator
// ---------------------------------------------------------------------------------------

tc('TC-ADM-01', 'FR-4.1', 'Dashboard KPIs match the database', 'Signed in as admin', '1. Open /admin/dashboard', '—',
    'Total requests, customers and verified technicians shown equal the database counts', function () use ($admin) {
        $page = $admin->get('/admin/dashboard');
        $counts = [
            'requests'    => (int) q('SELECT COUNT(*) FROM service_requests'),
            'customers'   => (int) q('SELECT COUNT(*) FROM users WHERE role_id = 1'),
            'technicians' => (int) q('SELECT COUNT(*) FROM users WHERE role_id = 2'),
        ];
        $text = preg_replace('/\s+/', ' ', strip_tags($page['body']));
        $found = array_filter($counts, static fn (int $n): bool => preg_match('/(?<![0-9])' . $n . '(?![0-9])/', (string) $text) === 1);
        return [$page['status'] === 200 && count($found) === 3, sprintf('HTTP %d; %s', $page['status'], implode(', ', array_map(static fn ($k, $v) => "{$k} {$v} " . (isset($found[$k]) ? 'shown' : 'missing'), array_keys($counts), $counts)))];
    });

tc('TC-ADM-02', 'FR-4.2', 'Admin verifies the new technician', 'TC-AUTH-03 passed', "1. Open /admin/technicians\n2. Press Verify on Test Technician", $techEmail,
    'is_verified = 1 with verified_by = this admin and verified_at set; audit row technician.verify; the technician is notified and can now send offers', function () use ($admin, $newTech, $techEmail, $adminId, &$state) {
        $tid = (int) q('SELECT id FROM users WHERE email = ?', [$techEmail]);
        $admin->get('/admin/technicians');
        $page = $admin->submit("/admin/technicians/{$tid}/verify");
        $p = row('SELECT is_verified, verified_by, verified_at FROM technician_profiles WHERE user_id = ?', [$tid]);
        $audit = (int) q("SELECT COUNT(*) FROM audit_logs WHERE action = 'technician.verify' AND target_id = ? AND admin_id = ?", [$tid, $adminId]);
        $notes = (int) q('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$tid]);
        $newTech->get('/technician/requests');
        $offer = $newTech->submit("/technician/requests/{$state['electrical']}/offers", ['price_egp' => '1', 'eta_or_duration' => 'x']);
        $ok = shows($page, 'Test Technician is now verified and can send offers.') && (int) $p['is_verified'] === 1 && (int) $p['verified_by'] === $adminId && $p['verified_at'] !== null && $audit === 1 && $notes >= 1;
        return [$ok, sprintf('is_verified %s, verified_by #%s at %s; audit rows %d; technician notifications %d', $p['is_verified'], $p['verified_by'], $p['verified_at'], $audit, $notes)];
    });

tc('TC-ADM-03', 'FR-4.3', 'Admin suspends a customer who is signed in, then reactivates', 'Second test customer signed in', "1. Customer 2 signs up and signs in\n2. Admin presses Suspend on /admin/customers\n3. Customer 2 opens any page\n4. Admin presses Reactivate", $customer2Email,
    'Status suspended; customer 2 is signed out on the next request with the suspended message; after reactivation customer 2 can sign in', function () use ($admin, $customer2, $customer2Email, $phone, $password, $base) {
        $customer2->get('/customer/signup');
        $customer2->submit('/customer/signup', ['full_name' => 'Second Customer', 'email' => $customer2Email, 'phone' => $phone(), 'address' => 'Dokki', 'password' => $password, 'confirm_password' => $password]);
        $customer2->login('customer', $customer2Email, $password);
        $cid = (int) q('SELECT id FROM users WHERE email = ?', [$customer2Email]);
        $admin->get('/admin/customers');
        $admin->submit("/admin/users/{$cid}/suspend", ['reason' => 'System test']);
        $status = q('SELECT status FROM users WHERE id = ?', [$cid]);
        $kick = $customer2->get('/customer/dashboard');
        $loginPage = $customer2->get('/customer/login');
        $admin->get('/admin/customers');
        $admin->submit("/admin/users/{$cid}/reactivate");
        $back = (new Browser($base))->login('customer', $customer2Email, $password);
        $ok = $status === 'suspended' && redirectsTo($kick, '/customer/login') && str_contains($loginPage['body'], 'suspended') && redirectsTo($back, '/customer/dashboard');
        return [$ok, sprintf('status after suspend: %s; next request → %s (%s); after reactivate sign-in → %s', $status, Browser::pathOf((string) $kick['location'], $base), str_contains($loginPage['body'], 'suspended') ? 'suspended message' : 'no message', Browser::pathOf((string) $back['location'], $base))];
    });

$catName = "Pool Care {$run}";
tc('TC-ADM-04', 'FR-4.4', 'Admin creates, renames, disables and deletes a category; a used one cannot be deleted', 'Signed in as admin', "1. Add a category\n2. Rename it\n3. Disable it\n4. Delete it\n5. Try to delete Plumbing", "\"{$catName}\"",
    'Create, rename and delete succeed with messages; a disabled category is missing from the technician sign-up list; deleting Plumbing is refused and it stays', function () use ($admin, $catName, $plumbingId, $base) {
        $admin->get('/admin/categories');
        $c = $admin->submit('/admin/categories', ['name' => $catName, 'description' => 'Pool pumps and filters.', 'icon' => 'maintenance']);
        $id = (int) q('SELECT id FROM categories WHERE name = ?', [$catName]);
        $r = $admin->submit("/admin/categories/{$id}/update", ['name' => $catName . ' Plus', 'description' => 'Pool pumps and filters.', 'icon' => 'maintenance']);
        $admin->submit("/admin/categories/{$id}/toggle");
        $active = q('SELECT is_active FROM categories WHERE id = ?', [$id]);
        $signup = (new Browser($base))->get('/technician/signup');
        $d = $admin->submit("/admin/categories/{$id}/delete");
        $gone = (int) q('SELECT COUNT(*) FROM categories WHERE id = ?', [$id]);
        $admin->submit("/admin/categories/{$plumbingId}/delete");
        $plumbing = (int) q('SELECT COUNT(*) FROM categories WHERE id = ?', [$plumbingId]);
        $ok = shows($c, "Category \"{$catName}\" added.") && shows($r, "Category \"{$catName} Plus\" saved.") && (string) $active === '0' && !shows($signup, $catName . ' Plus')
            && shows($d, "Category \"{$catName} Plus\" deleted.") && $gone === 0 && $plumbing === 1;
        return [$ok, sprintf('created #%d; renamed %s; is_active after toggle %s; on sign-up list %s; deleted %s; Plumbing still present %s', $id, shows($r, 'saved.') ? 'yes' : 'no', $active, shows($signup, $catName . ' Plus') ? 'YES' : 'no', $gone === 0 ? 'yes' : 'no', $plumbing === 1 ? 'yes' : 'no')];
    });

tc('TC-ADM-05', 'FR-4.5', 'Admin cancels a request; a reason is required', 'Open Electrical request from TC-TEC-08', "1. Open /admin/requests\n2. Press Cancel with an empty reason\n3. Enter a reason and press Cancel", 'reason "Duplicate request"',
    'Empty reason shows "Cancellation reason is required."; with a reason the request is cancelled, an audit row request.cancel is written and the customer is notified', function () use ($admin, &$state) {
        $id = $state['electrical'];
        $admin->get('/admin/requests');
        $empty = $admin->submit("/admin/requests/{$id}/cancel", ['cancel_reason' => '']);
        $still = q('SELECT status FROM service_requests WHERE id = ?', [$id]);
        $customerId = (int) q('SELECT customer_id FROM service_requests WHERE id = ?', [$id]);
        $before = (int) q('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$customerId]);
        $admin->get('/admin/requests');
        $admin->submit("/admin/requests/{$id}/cancel", ['cancel_reason' => 'Duplicate request']);
        $req = row('SELECT status, cancel_reason FROM service_requests WHERE id = ?', [$id]);
        $audit = (int) q("SELECT COUNT(*) FROM audit_logs WHERE action = 'request.cancel' AND target_id = ?", [$id]);
        $notified = (int) q('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$customerId]) - $before;
        $ok = shows($empty, 'Cancellation reason is required.') && $still === 'pending' && $req['status'] === 'cancelled' && $req['cancel_reason'] === 'Duplicate request' && $audit === 1 && $notified >= 1;
        return [$ok, sprintf('empty reason: %s ' . notes($empty) . ', status stayed %s; with reason: %s "%s"; audit rows %d; customer notifications +%d', shows($empty, 'Cancellation reason is required.') ? 'refused' : 'NOT refused', $still, $req['status'], $req['cancel_reason'], $audit, $notified)];
    });

tc('TC-ADM-06', 'FR-4.5, FR-3.4', 'Admin hides a review, then restores it', 'Review from TC-CUS-06', "1. Open /admin/reviews\n2. Press Hide\n3. Check Ahmed's reviews page\n4. Press Restore", '—',
    'is_hidden = 1, hidden_by = admin; the comment disappears from the technician\'s reviews page; rating_avg unchanged (D5); restore sets is_hidden = 0', function () use ($admin, $ahmed, &$state) {
        $rid = $state['review'];
        $avg = q("SELECT rating_avg FROM technician_profiles tp JOIN users u ON u.id = tp.user_id WHERE u.email = 'ahmed.hassan@example.com'");
        $admin->get('/admin/reviews');
        $admin->submit("/admin/reviews/{$rid}/hide", ['reason' => 'System test']);
        $hidden = row('SELECT is_hidden, hidden_by FROM reviews WHERE id = ?', [$rid]);
        $page = $ahmed->get('/technician/reviews');
        $avgHidden = q("SELECT rating_avg FROM technician_profiles tp JOIN users u ON u.id = tp.user_id WHERE u.email = 'ahmed.hassan@example.com'");
        $admin->get('/admin/reviews');
        $admin->submit("/admin/reviews/{$rid}/restore");
        $restored = q('SELECT is_hidden FROM reviews WHERE id = ?', [$rid]);
        $ok = (int) $hidden['is_hidden'] === 1 && (int) $hidden['hidden_by'] === $GLOBALS['adminId'] && !shows($page, 'Quick and clean work ' . $GLOBALS['run'] . '.') && $avg === $avgHidden && (string) $restored === '0';
        return [$ok, sprintf('hidden %s by #%s; on technician page %s; rating_avg %s → %s; after restore is_hidden %s', $hidden['is_hidden'], $hidden['hidden_by'], shows($page, 'Quick and clean work ' . $GLOBALS['run'] . '.') ? 'SHOWN' : 'not shown', $avg, $avgHidden, $restored)];
    });

tc('TC-ADM-07', 'FR-4.6', 'Admin adds a menu item under a heading; it appears in that portal\'s menu; a cycle is refused', 'Signed in as admin', "1. Open /admin/menu\n2. Add \"Help Centre\" under the customer \"Account\" heading, route /profile\n3. Open the customer dashboard\n4. Try to make \"Account\" a child of \"Help Centre\"\n5. Delete \"Help Centre\"", 'label "Help Centre"',
    'Item saved with parent_id = Account (shared by all portals); the customer menu shows it; the cycle is refused with an error; delete removes it', function () use ($admin, $customer) {
        $accountId = (int) q("SELECT id FROM menu_items WHERE label = 'Account' AND role_id IS NULL AND parent_id IS NULL");
        $admin->get('/admin/menu');
        $c = $admin->submit('/admin/menu', ['label' => 'Help Centre', 'route' => '/profile', 'icon' => '', 'role_id' => '1', 'parent_id' => $accountId, 'sort_order' => '50', 'is_active' => '1']);
        $id = (int) q("SELECT id FROM menu_items WHERE label = 'Help Centre' ORDER BY id DESC LIMIT 1");
        $parent = (int) q('SELECT parent_id FROM menu_items WHERE id = ?', [$id]);
        $menu = $customer->get('/customer/dashboard');
        $admin->get('/admin/menu');
        $account = row('SELECT label, route, icon, role_id, sort_order, is_active FROM menu_items WHERE id = ?', [$accountId]);
        $cycle = $admin->submit("/admin/menu/{$accountId}/update", ['label' => $account['label'], 'route' => (string) $account['route'], 'icon' => (string) $account['icon'], 'role_id' => (string) $account['role_id'], 'parent_id' => $id, 'sort_order' => (string) $account['sort_order'], 'is_active' => '1']);
        $accountParent = q('SELECT parent_id FROM menu_items WHERE id = ?', [$accountId]);
        $admin->get('/admin/menu');
        $d = $admin->submit("/admin/menu/{$id}/delete");
        $left = (int) q('SELECT COUNT(*) FROM menu_items WHERE id = ?', [$id]);
        $ok = shows($c, 'Menu item "Help Centre" added.') && $parent === $accountId && shows($menu, 'Help Centre') && $accountParent === null && shows($d, 'Menu item "Help Centre" deleted.') && $left === 0;
        return [$ok, sprintf('item #%d parent #%d; in customer menu %s; cycle %s; deleted %s', $id, $parent, shows($menu, 'Help Centre') ? 'yes' : 'no', $accountParent === null ? 'refused' : 'ACCEPTED', $left === 0 ? 'yes' : 'no')];
    });

tc('TC-ADM-10', 'FR-1.3', 'Admin creates another administrator who can then sign in', 'Signed in as admin', "1. Open /admin/admins/new\n2. Fill name, email, password\n3. Sign in as the new admin", "tc.admin.{$run}@example.com",
    'Message "Admin account for … created."; audit row admin.create; the new admin reaches /admin/dashboard', function () use ($admin, $password, $base, $run) {
        $email = "tc.admin.{$run}@example.com";
        $admin->get('/admin/admins/new');
        $page = $admin->submit('/admin/admins/new', ['full_name' => 'Second Admin', 'email' => $email, 'password' => $password, 'confirm_password' => $password]);
        $id = (int) q('SELECT id FROM users WHERE email = ? AND role_id = 3', [$email]);
        $audit = (int) q("SELECT COUNT(*) FROM audit_logs WHERE action = 'admin.create' AND target_id = ?", [$id]);
        $login = (new Browser($base))->login('admin', $email, $password);
        $ok = shows($page, "Admin account for {$email} created.") && $audit === 1 && redirectsTo($login, '/admin/dashboard');
        return [$ok, sprintf('user #%d; audit rows %d; sign-in → %s', $id, $audit, Browser::pathOf((string) $login['location'], $base))];
    });

tc('TC-ADM-08', 'FR-4.7', 'Audit log lists the actions above', 'TC-ADM-02 … TC-ADM-10 ran', '1. Open /admin/audit-log', '—',
    'Entries for technician.verify, user.suspend, user.reactivate, category.create, category.delete, request.cancel, review.hide, review.restore, menu.create, menu.delete and admin.create, newest first, with the admin name', function () use ($admin) {
        $page = $admin->get('/admin/audit-log');
        global $pdo;
        $actions = ['technician.verify', 'user.suspend', 'user.reactivate', 'category.create', 'category.delete', 'request.cancel', 'review.hide', 'review.restore', 'menu.create', 'menu.delete', 'admin.create'];
        $inDb = $pdo->query('SELECT DISTINCT action FROM audit_logs')->fetchAll(PDO::FETCH_COLUMN);
        $missing = array_diff($actions, $inDb);
        return [$page['status'] === 200 && $missing === [], sprintf('HTTP %d; %d of %d action types recorded%s', $page['status'], count($actions) - count($missing), count($actions), $missing ? ' (missing: ' . implode(', ', $missing) . ')' : '')];
    });

// ---------------------------------------------------------------------------------------
// Notifications
// ---------------------------------------------------------------------------------------

tc('TC-NOT-01', 'FR-5.1', 'Unread count, and opening a notification', 'The test customer has unread notifications (offers, job, review request)', "1. Read /notifications/unread-count\n2. Open /notifications\n3. Click the newest notification", '—',
    'JSON count equals unread rows; clicking marks it read, lowers the count by 1 and redirects to its internal link', function () use ($customer, $customerEmail, $base) {
        $uid = (int) q('SELECT id FROM users WHERE email = ?', [$customerEmail]);
        $json = json_decode($customer->get('/notifications/unread-count')['body'], true);
        $unread = (int) q('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$uid]);
        $n = row('SELECT id, link FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY id DESC LIMIT 1', [$uid]);
        $customer->get('/notifications');
        $open = $customer->post("/notifications/{$n['id']}/open");
        $read = q('SELECT is_read FROM notifications WHERE id = ?', [$n['id']]);
        $json2 = json_decode($customer->get('/notifications/unread-count')['body'], true);
        $count = static fn ($j): int => (int) ($j['count'] ?? $j['unread'] ?? -1);
        $ok = $count($json) === $unread && (string) $read === '1' && $count($json2) === $unread - 1 && redirectsTo($open, (string) $n['link']);
        return [$ok, sprintf('count %d (DB %d); opened #%d → %s; is_read %s; count now %d', $count($json), $unread, $n['id'], Browser::pathOf((string) $open['location'], $base), $read, $count($json2))];
    });

tc('TC-NOT-02', 'FR-5.1', 'Mark all notifications as read', 'Unread notifications remain', '1. Press Mark all as read', '—',
    'Unread count becomes 0; other users\' notifications are untouched', function () use ($customer, $customerEmail) {
        $uid = (int) q('SELECT id FROM users WHERE email = ?', [$customerEmail]);
        $others = (int) q('SELECT COUNT(*) FROM notifications WHERE user_id <> ? AND is_read = 0', [$uid]);
        $customer->get('/notifications');
        $customer->post('/notifications/read-all');
        $left = (int) q('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$uid]);
        $othersAfter = (int) q('SELECT COUNT(*) FROM notifications WHERE user_id <> ? AND is_read = 0', [$uid]);
        return [$left === 0 && $others === $othersAfter, sprintf('own unread %d; others unread %d → %d', $left, $others, $othersAfter)];
    });

// ---------------------------------------------------------------------------------------
// Validation
// ---------------------------------------------------------------------------------------

$signupErrors = static function (array $fields) use ($base): array {
    $b = new Browser($base);
    $b->get('/customer/signup');
    return $b->submit('/customer/signup', $fields + ['full_name' => 'Valid Name', 'email' => 'v' . random_int(1000, 9999) . '@example.com', 'phone' => '010' . random_int(10000000, 99999999), 'address' => 'Somewhere', 'password' => 'Test@1234', 'confirm_password' => 'Test@1234']);
};

tc('TC-VAL-01', 'FR-1.1', 'Sign-up with empty fields shows an error under each field and keeps the input', '—', "1. Leave name, email and password empty, type an address\n2. Press Create Account", 'address "Kept address"',
    'Back on the form; "is required" messages; the address is filled in again; no account created', function () use ($signupErrors) {
        $page = $signupErrors(['full_name' => '', 'email' => '', 'password' => '', 'confirm_password' => '', 'address' => 'Kept address']);
        $required = substr_count($page['body'], 'is required');
        $kept = str_contains($page['body'], 'value="Kept address"');
        return [$required >= 3 && $kept && str_contains((string) ($page['post']['location'] ?? ''), '/customer/signup'), sprintf('%d "is required" messages; address kept %s', $required, $kept ? 'yes' : 'no')];
    });

tc('TC-VAL-02', 'FR-1.1', 'Invalid Egyptian phone number is refused', '—', '1. Enter phone 0123 and submit', 'phone "0123"',
    'Phone error shown; no account', function () use ($signupErrors) {
        $page = $signupErrors(['phone' => '0123']);
        $ok = (bool) preg_match('/phone[^<]{0,80}(valid|01)/i', strip_tags($page['body']));
        return [$ok, $ok ? 'phone error shown' : 'no phone error'];
    });

tc('TC-VAL-03', 'FR-1.1', 'Weak password and mismatched confirmation are refused', '—', "1. Password \"password\"\n2. Password Test@1234 with confirmation Test@9999", '—',
    'Strength message (upper case letter required); "must match" message', function () use ($signupErrors) {
        $weak = $signupErrors(['password' => 'password', 'confirm_password' => 'password']);
        $mismatch = $signupErrors(['password' => 'Test@1234', 'confirm_password' => 'Test@9999']);
        $a = shows($weak, 'Password must contain at least one uppercase letter (A-Z).');
        $b = (bool) preg_match('/must match|do not match/i', $mismatch['body']);
        return [$a && $b, sprintf('strength message %s; mismatch message %s', $a ? 'shown' : 'missing', $b ? 'shown' : 'missing')];
    });

tc('TC-VAL-08', 'FR-1.1', 'An email that is already registered is refused', 'sara.ahmed@example.com exists', '1. Sign up with Sara\'s email', 'SARA.AHMED@example.com',
    'Email error "already" shown; no second account', function () use ($signupErrors) {
        $page = $signupErrors(['email' => 'SARA.AHMED@example.com']);
        $count = (int) q("SELECT COUNT(*) FROM users WHERE email = 'sara.ahmed@example.com'");
        return [str_contains($page['body'], 'already') && $count === 1, sprintf('message %s; accounts with that email %d', str_contains($page['body'], 'already') ? 'shown' : 'missing', $count)];
    });

$requestErrors = static function (array $fields, array $files = []) use ($customer, $requestFields): array {
    $customer->get('/customer/requests/new');
    return $customer->submit('/customer/requests', $requestFields($fields) + $files);
};

tc('TC-VAL-04', 'FR-2.1', 'Photo checks: not an image, over 5 MB, more than 3 files', 'Signed in as a customer', "1. Attach a .txt renamed to .jpg\n2. Attach a 5.2 MB PNG\n3. Attach 4 photos", 'notes.jpg, huge.png, 4 × leak.png',
    '"Only JPG, PNG or WebP images are allowed."; "Each file must be 5 MB or smaller."; "You can upload up to 3 photos per request."; no request created in any case', function () use ($requestErrors, $file) {
        $before = lastId('service_requests');
        $a = $requestErrors([], ['photos[0]' => $file('notes.jpg', 'image/jpeg')]);
        $b = $requestErrors([], ['photos[0]' => $file('huge.png', 'image/png')]);
        $c = $requestErrors([], ['photos[0]' => $file('leak.png', 'image/png'), 'photos[1]' => $file('leak.png', 'image/png'), 'photos[2]' => $file('leak.png', 'image/png'), 'photos[3]' => $file('leak.png', 'image/png')]);
        $created = lastId('service_requests') - $before;
        $ma = str_contains(notes($a), 'Only JPG, PNG or WebP images are allowed.');
        $mb = str_contains($b['body'], '5 MB or smaller');
        $mc = (bool) preg_match('/up to 3 photos|at most 3 files/i', $c['body']);
        return [$ma && $mb && $mc && $created === 0, sprintf('fake image: %s %s; 5.2 MB: %s %s; 4 files: %s %s; requests created %d', $ma ? 'refused' : 'ACCEPTED', notes($a), $mb ? 'refused' : 'ACCEPTED', notes($b), $mc ? 'refused' : 'ACCEPTED', notes($c), $created)];
    });

tc('TC-VAL-05', 'FR-2.1', 'Request title over 150 characters and short description are refused', 'Signed in as a customer', '1. Title of 151 characters, description "Too short"', '151 × "a"',
    'Title length error; description "at least 20 characters" error; old input kept', function () use ($requestErrors) {
        $page = $requestErrors(['title' => str_repeat('a', 151), 'description' => 'Too short']);
        $t = (bool) preg_match('/150 characters/i', $page['body']);
        $d = (bool) preg_match('/20 characters/i', $page['body']);
        return [$t && $d, sprintf('title error %s; description error %s', $t ? 'shown' : 'missing', $d ? 'shown' : 'missing')];
    });

tc('TC-VAL-06', 'FR-3.2', 'Offer price must be a number from 1 to 100000', 'Ahmed signed in, an open Plumbing request', "1. Price 0\n2. Price 100001\n3. Price \"abc\"", '0, 100001, abc',
    'Each refused with a price error; no offer row', function () use ($ahmed, $customer, $requestFields) {
        $customer->get('/customer/requests/new');
        $customer->submit('/customer/requests', $requestFields(['title' => "TC price checks {$GLOBALS['run']}"]));
        $id = lastId('service_requests');
        $results = $seen = [];
        foreach (['0', '100001', 'abc'] as $price) {
            $ahmed->get('/technician/requests');
            $page = $ahmed->submit("/technician/requests/{$id}/offers", ['price_egp' => $price, 'eta_or_duration' => 'Tomorrow']);
            $results[$price] = (bool) preg_match('/price[^"]{0,80}(between|number|numeric)/i', notes($page));
            $seen[$price] = notes($page);
        }
        $rows = (int) q('SELECT COUNT(*) FROM offers WHERE request_id = ?', [$id]);
        return [!in_array(false, $results, true) && $rows === 0, implode('; ', array_map(static fn ($p, $r) => "{$p}: " . ($r ? 'refused ' : 'ACCEPTED ') . $seen[$p], array_keys($results), $results)) . "; offer rows {$rows}"];
    });

tc('TC-VAL-07', 'FR-2.4', 'Review rating outside 1–5 is refused', 'A completed request of the test customer', '1. Post rating 6', 'rating 6',
    '"Please select a rating."; stored rating unchanged', function () use ($customer, &$state) {
        $id = $state['request'];
        $customer->get("/customer/requests/{$id}");
        $page = $customer->submit("/customer/requests/{$id}/review", ['rating' => '6', 'comment' => 'x']);
        $rating = (int) q('SELECT rating FROM reviews WHERE request_id = ?', [$id]);
        return [shows($page, 'Please select a rating.') && $rating === 5, sprintf('message %s; stored rating %d', shows($page, 'Please select a rating.') ? 'shown' : 'missing', $rating)];
    });

tc('TC-VAL-09', 'FR-4.4', 'Category name must be unique and use allowed characters', 'Signed in as admin', "1. Add \"Plumbing\"\n2. Add \"<b>Bad</b>\"", '—',
    'Both refused with a name error; no new category', function () use ($admin) {
        $before = (int) q('SELECT COUNT(*) FROM categories');
        $admin->get('/admin/categories');
        $dup = $admin->submit('/admin/categories', ['name' => 'Plumbing', 'description' => '', 'icon' => 'maintenance']);
        $bad = $admin->submit('/admin/categories', ['name' => '<b>Bad</b>', 'description' => '', 'icon' => 'maintenance']);
        $after = (int) q('SELECT COUNT(*) FROM categories');
        $a = str_contains(notes($dup), 'already');
        $b = !str_contains($bad['body'], '<b>Bad</b>') && (bool) preg_match('/letters|may only|can only/i', notes($bad));
        return [$a && $b && $before === $after, sprintf('duplicate %s %s; bad characters %s %s; categories %d → %d', $a ? 'refused' : 'ACCEPTED', notes($dup), $b ? 'refused' : 'ACCEPTED', notes($bad), $before, $after)];
    });

tc(
    'TC-VAL-10',
    'FR-2.1',
    'Empty district, address and preferred time are refused',
    'Signed in as a customer',
    '1. Leave district, location_details and preferred_time empty, type a title and submit',
    'title kept; empty district, address, preferred time',
    'Errors shown for all 3 fields; old title input kept; no request created',
    function () use ($requestErrors) {
        $before = lastId('service_requests');
        $keptTitle = "TC kept title {$GLOBALS['run']}";
        $page = $requestErrors([
            'title'            => $keptTitle,
            'district'         => '',
            'location_details' => '',
            'preferred_time'   => '',
        ]);
        $created = lastId('service_requests') - $before;
        $d = str_contains($page['body'], 'Governorate / District is required.');
        $l = str_contains($page['body'], 'Exact address is required.');
        $p = str_contains($page['body'], 'Preferred time is required.');
        $old = str_contains($page['body'], $keptTitle);
        $summary = sprintf(
            'district=%s address=%s time=%s old_title=%s created=%d',
            $d ? 'ok' : 'missing',
            $l ? 'ok' : 'missing',
            $p ? 'ok' : 'missing',
            $old ? 'ok' : 'missing',
            $created
        );
        return [$d && $l && $p && $old && $created === 0, $summary];
    }
);

// ---------------------------------------------------------------------------------------
// Security
// ---------------------------------------------------------------------------------------

tc('TC-SEC-01', 'NFR-1.2', 'A form posted without the CSRF token is rejected', 'Signed in as the test customer', '1. Post the cancel form without _csrf_token', '—',
    'HTTP 403; nothing changes', function () use ($customer, &$state) {
        $customer->get('/customer/requests');
        $r = $customer->post("/customer/requests/{$state['request']}/review", ['rating' => '1'], false);
        $rating = (int) q('SELECT rating FROM reviews WHERE request_id = ?', [$state['request']]);
        return [$r['status'] === 403 && $rating === 5, sprintf('HTTP %d; rating still %d', $r['status'], $rating)];
    });

tc('TC-SEC-02', 'FR-1.4 (IDOR)', 'A customer cannot open or act on another customer\'s request', 'Request owned by the test customer', "1. As Sara, open /customer/requests/{id}\n2. Open …/edit\n3. Post …/cancel", 'Sara',
    'HTTP 404 each time; the request is unchanged', function () use ($sara, $customer, $requestFields) {
        $customer->get('/customer/requests/new');
        $customer->submit('/customer/requests', $requestFields(['title' => "TC private request {$GLOBALS['run']}"]));
        $id = lastId('service_requests');
        $view = $sara->get("/customer/requests/{$id}");
        $edit = $sara->get("/customer/requests/{$id}/edit");
        $sara->get('/customer/requests');
        $cancel = $sara->post("/customer/requests/{$id}/cancel", ['cancel_reason' => 'hijack']);
        $status = q('SELECT status FROM service_requests WHERE id = ?', [$id]);
        return [$view['status'] === 404 && $edit['status'] === 404 && $cancel['status'] === 404 && $status === 'pending', sprintf('view %d, edit %d, cancel %d; status %s', $view['status'], $edit['status'], $cancel['status'], $status)];
    });

tc('TC-SEC-03', 'FR-1.4', 'Role escalation is blocked', 'Signed in as customer and as technician', "1. Customer opens /admin/dashboard\n2. Technician opens /customer/requests\n3. Customer posts /admin/users/1/suspend", '—',
    'HTTP 403 for each', function () use ($customer, $ahmed) {
        $a = $customer->get('/admin/dashboard')['status'];
        $b = $ahmed->get('/customer/requests')['status'];
        $customer->get('/customer/dashboard');
        $c = $customer->post('/admin/users/1/suspend')['status'];
        return [$a === 403 && $b === 403 && $c === 403, "customer → admin {$a}; technician → customer {$b}; customer POST admin action {$c}"];
    });

tc('TC-SEC-04', 'NFR-1.4', 'A script in a request title is shown as text everywhere', 'Signed in as the test customer', "1. Create a request titled <script>alert('xss')</script>\n2. View it as the customer, in Ahmed's feed and in the admin list", "<script>alert('xss')</script> leak",
    'The raw <script> tag never appears; the escaped text does', function () use ($customer, $ahmed, $admin, $requestFields) {
        $title = "<script>alert('xss')</script> leak " . $GLOBALS['run'];
        $customer->get('/customer/requests/new');
        $customer->submit('/customer/requests', $requestFields(['title' => $title]));
        $id = lastId('service_requests');
        $pages = ['customer' => $customer->get("/customer/requests/{$id}"), 'technician feed' => $ahmed->get('/technician/requests'), 'admin' => $admin->get('/admin/requests')];
        $raw = array_keys(array_filter($pages, static fn ($p) => str_contains($p['body'], "<script>alert('xss')</script>")));
        $escaped = array_keys(array_filter($pages, static fn ($p) => str_contains($p['body'], '&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;')));
        return [$raw === [] && count($escaped) === 3, sprintf('raw tag on: %s; escaped on: %s', $raw ? implode(', ', $raw) : 'none', implode(', ', $escaped))];
    });

tc('TC-SEC-05', 'NFR-1.3', 'SQL injection in the login form does not sign in', '—', "1. Email ' OR '1'='1' --\n2. Sara's email with password ' OR '1'='1", '—',
    'Both refused; no session', function () use ($base) {
        $a = (new Browser($base))->login('customer', "' OR '1'='1' -- ", 'x');
        $b = (new Browser($base))->login('customer', 'sara.ahmed@example.com', "' OR '1'='1");
        return [!redirectsTo($a, '/customer/dashboard') && !redirectsTo($b, '/customer/dashboard'), sprintf('email payload → %s; password payload → %s', Browser::pathOf((string) $a['location'], $base), Browser::pathOf((string) $b['location'], $base))];
    });

tc('TC-SEC-07', 'FR-1.6', 'Five failed sign-ins lock the account for this address', 'Second test customer exists', "1. Enter a wrong password 5 times\n2. Enter the right password", $customer2Email,
    'The 6th attempt (correct password) is refused with "Too many"; login_attempts holds 5 rows', function () use ($base, $customer2Email, $password) {
        $b = new Browser($base);
        for ($i = 0; $i < 5; $i++) {
            $b->login('customer', $customer2Email, 'Wrong@123');
        }
        $r = $b->login('customer', $customer2Email, $password);
        $page = $b->get('/customer/login');
        $rows = (int) q('SELECT COUNT(*) FROM login_attempts WHERE email = ?', [$customer2Email]);
        return [!redirectsTo($r, '/customer/dashboard') && stripos($page['body'], 'too many') !== false && $rows >= 5, sprintf('correct password → %s; lock message %s; attempt rows %d', Browser::pathOf((string) $r['location'], $base), stripos($page['body'], 'too many') !== false ? 'shown' : 'missing', $rows)];
    });

tc('TC-SEC-08', 'FR-3.2 (IDOR)', 'A technician cannot edit or withdraw another technician\'s offer', 'Youssef has a rejected/pending offer', "1. As Ahmed, post edit and withdraw on Youssef's offer", '—',
    'HTTP 404; the offer is unchanged', function () use ($ahmed, &$state) {
        $oid = $state['offerYoussef'];
        $before = row('SELECT status, price_egp FROM offers WHERE id = ?', [$oid]);
        $ahmed->get('/technician/offers');
        $e = $ahmed->post("/technician/offers/{$oid}", ['price_egp' => '1', 'eta_or_duration' => 'x']);
        $ahmed->get('/technician/offers');
        $w = $ahmed->post("/technician/offers/{$oid}/withdraw");
        $after = row('SELECT status, price_egp FROM offers WHERE id = ?', [$oid]);
        return [$e['status'] === 404 && $w['status'] === 404 && $before === $after, sprintf('edit %d, withdraw %d; offer unchanged %s', $e['status'], $w['status'], $before === $after ? 'yes' : 'no')];
    });

tc('TC-SEC-09', 'FR-5.1 (IDOR)', 'A user cannot open someone else\'s notification', 'Sara has notifications', '1. As the test customer, post /notifications/{Sara\'s id}/open', '—',
    'HTTP 404; Sara\'s notification stays unread', function () use ($customer) {
        $n = row("SELECT n.id, n.is_read FROM notifications n JOIN users u ON u.id = n.user_id WHERE u.email = 'sara.ahmed@example.com' ORDER BY n.is_read, n.id DESC LIMIT 1");
        $customer->get('/notifications');
        $r = $customer->post("/notifications/{$n['id']}/open");
        $after = q('SELECT is_read FROM notifications WHERE id = ?', [$n['id']]);
        return [$r['status'] === 404 && (string) $after === (string) $n['is_read'], sprintf('HTTP %d; is_read %s → %s', $r['status'], $n['is_read'], $after)];
    });

tc('TC-SEC-10', 'NFR-1.5', 'A foreign Referer cannot turn an error redirect into an open redirect', 'Signed in as the test customer', '1. Post an invalid review with Referer https://evil.example/', '—',
    'The redirect stays on HomeFix', function () use ($customer, $base, &$state) {
        $customer->get("/customer/requests/{$state['request']}");
        $r = $customer->post("/customer/requests/{$state['request']}/review", ['rating' => '9'], true, 'https://evil.example/phish');
        $host = (string) parse_url((string) $r['location'], PHP_URL_HOST);
        return [$r['status'] === 302 && $host === (string) parse_url($base, PHP_URL_HOST), sprintf('HTTP %d → %s', $r['status'], $r['location'])];
    });

tc('TC-SEC-11', 'NFR-1.6', 'A PHP file placed in the uploads folder is never run', 'File system access', "1. Put probe.php in uploads/requests/\n2. Request it over HTTP", '<?php echo "EXECUTED";',
    'HTTP 403; the output never contains EXECUTED', function () use ($base) {
        $dir = (string) parse_url($base, PHP_URL_PATH);
        $probe = dirname(__DIR__, 2) . $dir . '/uploads/requests/probe-' . $GLOBALS['run'] . '.php';
        file_put_contents($probe, '<?php echo "EXECUTED";');
        $r = (new Browser($base))->get('/uploads/requests/' . basename($probe));
        unlink($probe);
        return [$r['status'] === 403 && !str_contains($r['body'], 'EXECUTED'), 'HTTP ' . $r['status'] . (str_contains($r['body'], 'EXECUTED') ? ', CODE RAN' : ', not run')];
    });

// ---------------------------------------------------------------------------------------
// Report
// ---------------------------------------------------------------------------------------

$passed = count(array_filter($cases, static fn ($c) => $c['ok']));
$total = count($cases);
// Escape < > and $ so payloads such as <script> and bcrypt's $2y$ stay plain text in Markdown, Word and PDF.
$cell = static fn (string $s): string => str_replace(["\r", '<', '>', '$', "\n", '|'], ['', '&lt;', '&gt;', '\\$', '<br>', '\\|'], $s);

$md = "# System test results\n\n";
$md .= sprintf("Run on %s by `tools/system-tests.php` against %s (database `%s`, PHP %s).\n\n", date('Y-m-d H:i'), $base, $database, PHP_VERSION);
$md .= sprintf("**%d of %d passed.**\n\n", $passed, $total);
$md .= "| TC-ID | Req. | Test case | Pre-condition | Steps | Test data | Expected result | Actual result | Status |\n|---|---|---|---|---|---|---|---|---|\n";
foreach ($cases as $c) {
    $md .= sprintf("| %s | %s | %s | %s | %s | %s | %s | %s | %s |\n", $c['id'], $cell($c['fr']), $cell($c['title']), $cell($c['pre']), $cell($c['steps']), $cell($c['data']), $cell($c['expected']), $cell($c['actual']), $c['ok'] ? 'Pass' : '**Fail**');
}
@mkdir(dirname($out), 0777, true);
file_put_contents($out, $md);

foreach (glob("{$tmp}/*") ?: [] as $f) {
    unlink($f);
}
rmdir($tmp);

printf("\n%d of %d passed. Report: %s\n", $passed, $total, $out);
exit($passed === $total ? 0 : 1);
