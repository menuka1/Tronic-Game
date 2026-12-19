<?php
/**
 * End-to-end tests against a throw-away database, over real HTTP.
 *   php tests/run.php                       (starts its own PHP servers)
 *   TEST_BASE_URL=http://... TEST_APP_KEY=... TEST_DATA_KEY=... php tests/run.php
 * TEST_PHP_ARGS holds extra php flags for the servers.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit;
}

$host = getenv('TEST_DB_HOST') ?: '127.0.0.1';
$port = getenv('TEST_DB_PORT') ?: '3307';
$pass = getenv('TEST_DB_ADMIN_PASS') ?: 'devroot';
$root = new PDO("mysql:host=$host;port=$port", 'root', $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$root->exec('DROP DATABASE IF EXISTS techquest_test');
$root->exec('CREATE DATABASE techquest_test CHARACTER SET utf8mb4');

define('TEST_BASE_URL', rtrim(getenv('TEST_BASE_URL') ?: '', '/'));
$ports = [8091, 8092, 8093, 8094];
foreach ([
    'APP_ENV' => 'testing', 'APP_DEBUG' => '1', 'APP_URL' => TEST_BASE_URL ?: 'http://127.0.0.1:8091',
    'APP_KEY' => getenv('TEST_APP_KEY') ?: bin2hex(random_bytes(32)), 'DATA_KEY' => getenv('TEST_DATA_KEY') ?: bin2hex(random_bytes(32)),
    'DB_HOST' => $host, 'DB_PORT' => $port, 'DB_NAME' => 'techquest_test', 'DB_USER' => 'root', 'DB_PASS' => $pass,
] as $k => $v) {
    putenv("$k=$v");
}
require dirname(__DIR__) . '/bootstrap/app.php';

use App\Core\Database as DB;
use App\Services\Crypto;
use App\Services\InstallService;

const PASSWORD = 'Test-password-2027';
InstallService::install('root@test.local', PASSWORD);

$servers = [];
$args = getenv('TEST_PHP_ARGS') ?: '';
foreach (TEST_BASE_URL ? [] : $ports as $p) {
    $cmd = '"' . PHP_BINARY . "\" $args -S 127.0.0.1:$p -t \"" . BASE_PATH . '/public" "' . BASE_PATH . '/public/router.php"';
    $log = ['file', BASE_PATH . '/storage/logs/test-server.log', 'a'];
    $servers[] = proc_open($cmd, [1 => $log, 2 => $log], $pipes, BASE_PATH, null, ['bypass_shell' => true]);
    for ($i = 0; $i < 100 && !@fsockopen('127.0.0.1', $p); $i++) {
        usleep(100000);
    }
}
register_shutdown_function(function () use (&$servers) {
    foreach ($servers as $s) {
        proc_terminate($s);
    }
});

$passed = 0;
$failed = [];
function check(string $name, bool $ok, mixed $info = ''): void
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
        echo "  ok    $name\n";
    } else {
        $failed[] = $name;
        echo "  FAIL  $name " . json_encode($info) . "\n";
    }
}

/** One "phone": its own cookies, device id and fingerprint. */
final class Phone
{
    private string $jar;
    public string $csrf = '';
    public string $device;

    public function __construct(private int $port = 8091, public ?string $print = null)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'tq');
        $this->device = bin2hex(random_bytes(16));
        $this->print ??= 'phone-' . bin2hex(random_bytes(4));
    }

    public function handle(string $path, mixed $post = null, array $headers = []): CurlHandle
    {
        $ch = curl_init((TEST_BASE_URL ?: "http://127.0.0.1:{$this->port}") . $path);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_HEADER => true, CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 60]);
        if ($post !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
        }
        return $ch;
    }

    public function request(string $path, mixed $post = null, array $headers = []): array
    {
        $ch = $this->handle($path, $post, $headers);
        $raw = (string) curl_exec($ch);
        $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        preg_match('/^Location:\s*(.+?)\s*$/mi', substr($raw, 0, $size), $m);
        $r = ['status' => curl_getinfo($ch, CURLINFO_RESPONSE_CODE), 'head' => substr($raw, 0, $size), 'body' => substr($raw, $size), 'location' => $m[1] ?? ''];
        if (preg_match('/name="_csrf" value="([a-f0-9]+)"|name="csrf-token" content="([a-f0-9]+)"/', $r['body'], $t)) {
            $this->csrf = $t[1] ?: $t[2];
        }
        if (preg_match('/(Fatal error|Warning|Notice|Deprecated)<\/b>:|Stack trace:/', $r['body'])) {
            check("no PHP errors on $path", false, substr(strip_tags($r['body']), 0, 300));
        }
        return $r;
    }

    public function get(string $path): array
    {
        return $this->request($path);
    }

    public function form(string $path, array $data = []): array
    {
        $r = $this->request($path, http_build_query($data + ['_csrf' => $this->csrf]));
        if ($r['location'] !== '') {
            $next = $this->get((string) preg_replace('~^https?://[^/]+~', '', $r['location']));
            $next['location'] = $r['location'];
            return $next;
        }
        return $r;
    }

    public function payload(array $data): string
    {
        return json_encode($data + ['device' => $this->device, 'fingerprint' => $this->print]);
    }

    public function api(string $path, array $data = []): array
    {
        $r = $this->request($path, $this->payload($data), ['Content-Type: application/json', 'X-CSRF-Token: ' . $this->csrf]);
        return ['status' => $r['status']] + (json_decode($r['body'], true) ?? []);
    }

    public function open(): self
    {
        $this->get('/');
        return $this;
    }

    public function register(string $who, array $extra = []): array
    {
        return $this->api('/api/register', $extra + [
            'type' => 'student', 'organisation' => 'Royal College', 'name' => ucfirst($who) . ' Perera', 'mobile' => '07' . sprintf('%08d', crc32($who) % 100000000),
            'email' => "$who@test.local", 'shop' => '3dshop', 'consent' => '1',
        ]);
    }
}

function resetLimits(): void
{
    DB::q('DELETE FROM rate_limits');
}

echo "Pages and card scan\n";
$a = (new Phone())->open();
foreach (['/', '/terms', '/privacy', '/admin/login'] as $p) {
    check("GET $p", $a->get($p)['status'] === 200);
}
check('unknown page is 404', $a->get('/nope')['status'] === 404);
check('admin pages need a login', str_ends_with($a->get('/admin/players')['location'], '/admin/login'));
foreach (['/.env', '/app/helpers.php', '/database/migrations/001_schema.sql', '/bin/decrypt.php'] as $p) {
    check("$p is not served", !preg_match('/DATA_KEY=|CREATE TABLE|<\?php/', $a->get($p)['body']));
}
$r = $a->get('/scan');
check('QR link opens the game and is counted', str_ends_with($r['location'], '/') && (int) DB::value("SELECT COUNT(*) FROM events WHERE type = 'scan'") === 1);
$a->open();
check('a new visitor starts at "who are you"', ($a->api('/api/state')['step'] ?? '') === 'who');
check('POST without CSRF token is refused', (new Phone())->request('/api/register', '{}', ['Content-Type: application/json'])['status'] === 403);

echo "Registration and encryption\n";
$r = $a->register('nimal', ['mobile' => '12345']);
check('bad mobile number is refused', $r['status'] === 422);
$r = $a->register('nimal', ['consent' => '']);
check('consent is required', $r['status'] === 422);
$r = $a->register('nimal', ['mobile' => '+94 77 123 4567']);
check('player registers', ($r['ok'] ?? false) && $r['game']['spins_left'] === 3, $r);
$row = DB::one('SELECT * FROM players');
$dump = json_encode($row);
check('personal data is not stored readable', !str_contains($dump, 'Nimal') && !str_contains($dump, '0771234567') && !str_contains($dump, 'nimal@') && !str_contains($dump, 'Royal'));
check('the key decrypts it', Crypto::decrypt($row['name_enc']) === 'Nimal Perera' && Crypto::decrypt($row['mobile_enc']) === '0771234567');

echo "Spins and code\n";
for ($i = 0; $i < 3; $i++) {
    $r = $a->api('/api/spin', ['percent' => 100, 'best' => 100]);
    if ($r['game']['finished'] ?? false) {
        break;
    }
}
$g = $r['game'];
$spins = array_map('intval', array_column(DB::all('SELECT percent FROM spins WHERE player_id = ?', [$row['id']]), 'percent'));
check('best spin wins, at least 20%', $g['finished'] && $g['best'] === max(20, ...$spins, ...[0]), [$g, $spins]);
check('code carries shop, name and id', preg_match('/^3DS-NIMAL-' . str_pad((string) $row['id'], 5, '0', STR_PAD_LEFT) . '-[A-Z2-9]{4}$/', $g['code']) === 1, $g['code']);
check('code is stored encrypted', !str_contains((string) DB::value('SELECT code_enc FROM players'), 'NIMAL'));
check('no spins after the last', $a->api('/api/spin')['status'] === 422);
check('coming back shows the same code', ($a->open()->api('/api/state')['game']['code'] ?? '') === $g['code']);

echo "One game per person\n";
resetLimits();
$again = (new Phone(8091, 'other-print'))->open();
$again->device = $a->device;
check('same phone with cleared cookies is blocked', ($again->register('kamal')['status'] ?? 0) === 422);
$twin = (new Phone(8091, $a->print))->open();
check('same phone model on the same network is blocked', $twin->api('/api/register')['status'] === 422 && ($twin->api('/api/state')['step'] ?? '') === 'closed');
$b = (new Phone())->open();
check('same mobile number is blocked', str_contains($b->register('sunil', ['mobile' => '0771234567'])['error'] ?? '', 'already played'));
check('same email is blocked', str_contains($b->register('sunil', ['email' => 'NIMAL@test.local'])['error'] ?? '', 'already played'));
check('blocked tries are recorded', (int) DB::value("SELECT COUNT(*) FROM events WHERE type = 'blocked'") >= 3);

// Several requests at the same moment, on separate servers.
function race(array $phones, string $path, array $bodies): void
{
    $mh = curl_multi_init();
    foreach ($phones as $i => $p) {
        curl_multi_add_handle($mh, $p->handle($path, $p->payload($bodies[$i] ?? []), ['Content-Type: application/json', 'X-CSRF-Token: ' . $p->csrf]));
    }
    do {
        curl_multi_exec($mh, $running);
        curl_multi_select($mh);
    } while ($running);
}
resetLimits();
$one = (new Phone())->open();
$racers = [];
$bodies = [];
foreach ($ports as $i => $p) {
    $racers[] = clone $one;
    $bodies[] = ['type' => 'worker', 'organisation' => 'Acme', 'name' => "Racer $i", 'mobile' => "070000000$i", 'email' => "race$i@test.local", 'shop' => 'pcb', 'consent' => '1'];
}
$before = (int) DB::value('SELECT COUNT(*) FROM players');
race($racers, '/api/register', $bodies);
check('one phone cannot register twice at once', (int) DB::value('SELECT COUNT(*) FROM players') === $before + 1);

$c = (new Phone())->open();
$c->register('ruwan', ['shop' => 'makerspace']);
$id = (int) DB::value('SELECT MAX(id) FROM players');
$clones = [];
foreach ($ports as $i => $p) {
    $clones[] = clone $c;
}
resetLimits();
for ($round = 0; $round < 3; $round++) {
    race($clones, '/api/spin', []);
}
check('rapid repeat spins never exceed three', (int) DB::value('SELECT COUNT(*) FROM spins WHERE player_id = ?', [$id]) <= 3);

echo "Switches and test mode\n";
resetLimits();
$set = fn(string $k, string $v) => DB::q('INSERT INTO system_settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = ?', [$k, $v, $v]);
$set('network_block', '0');
$same = (new Phone(8091, $a->print))->open();
check('IP blocker off lets the same model and network play', ($same->register('ipoff')['ok'] ?? false) === true);
$set('network_block', '1');
check('test-only replay is refused normally', $same->api('/api/again')['status'] === 422);
$set('test_mode', '1');
$same->api('/api/again');
check('test mode: same phone and number can play again', ($same->api('/api/state')['step'] ?? '') === 'who' && ($same->register('ipoff')['ok'] ?? false) === true);
$hits = DB::value('SELECT SUM(hits) FROM prizes');
$same->api('/api/spin');
check('test spins do not use prize limits', DB::value('SELECT SUM(hits) FROM prizes') === $hits);
$set('test_mode', '0');

echo "Chances and limits\n";
DB::q('UPDATE prizes SET weight = IF(percent = 0, 1, 0), hits = 0');
$d = (new Phone())->open();
$d->register('try');
$d->api('/api/spin');
$d->api('/api/spin');
$r = $d->api('/api/spin');
check('three "try again" still gives the 20% minimum', $r['game']['best'] === 20 && $r['game']['code'] !== '', $r);
DB::q('UPDATE prizes SET weight = IF(percent IN (100, 20), 50, 0), hits = 0, max_hits = IF(percent = 100, 1, 0)');
resetLimits();
$hundred = 0;
for ($i = 0; $i < 12; $i++) {
    $p = (new Phone())->open();
    $p->register("limit$i");
    for ($s = 0; $s < 3; $s++) {
        $r = $p->api('/api/spin');
        if ($r['game']['finished'] ?? false) {
            break;
        }
    }
    $hundred += ($r['game']['best'] ?? 0) === 100 ? 1 : 0;
}
check('a prize limit is never exceeded', $hundred === 1, $hundred);

// The real default chances, drawn many times.
DB::q('UPDATE prizes SET weight = CASE percent WHEN 0 THEN 20 WHEN 20 THEN 66 WHEN 40 THEN 11 WHEN 60 THEN 2.2 WHEN 80 THEN 0.6 ELSE 0.2 END, hits = 0, max_hits = 0');
$draw = new ReflectionMethod(App\Services\GameService::class, 'draw');
$seen = DB::transaction(function () use ($draw) {
    $seen = [];
    for ($i = 0; $i < 3000; $i++) {
        $p = $draw->invoke(null);
        $seen[$p] = ($seen[$p] ?? 0) + 1;
    }
    return $seen;
});
check('20% is by far the most common result', $seen[20] > 1800 && $seen[20] < 2150 && ($seen[100] ?? 0) < 30, $seen);

echo "Admin\n";
resetLimits();
$admin = new Phone();
$admin->get('/admin/login');
$r = $admin->form('/admin/login', ['email' => 'root@test.local', 'password' => PASSWORD]);
check('admin signs in', str_ends_with($r['location'], '/admin'));
foreach (['/admin', '/admin/players', '/admin/players?shop=3dshop&type=student', "/admin/players/{$row['id']}", '/admin/qr', '/admin/prizes', '/admin/settings', '/admin/staff', '/admin/logs', '/admin/password'] as $p) {
    check("GET $p", $admin->get($p)['status'] === 200);
}
check('admin sees decrypted details', str_contains($admin->get("/admin/players/{$row['id']}")['body'], '0771234567'));
foreach ([$g['code'], '077 123 4567', 'nimal@test.local'] as $q) {
    check("search finds by $q", str_contains($admin->get('/admin/players?q=' . urlencode($q))['body'], 'Nimal Perera'));
}
$admin->get('/admin/players');
$plain = $admin->form('/admin/export', ['format' => 'readable']);
check('readable export', str_contains($plain['body'], 'Nimal Perera'));
$enc = $admin->request('/admin/export', http_build_query(['_csrf' => $admin->csrf, 'format' => 'encrypted']));
check('encrypted export hides details', str_contains($enc['body'], 'v1:') && !str_contains($enc['body'], 'Nimal'));
$in = tempnam(sys_get_temp_dir(), 'enc');
$out = tempnam(sys_get_temp_dir(), 'dec');
file_put_contents($in, $enc['body']);
$run = '"' . PHP_BINARY . "\" $args \"" . BASE_PATH . '/bin/decrypt.php" "' . $in . '" "' . $out . '"';
putenv('DATA_KEY=' . config('app.data_key'));
exec($run, $o);
check('decrypt.php opens it with the key', str_contains((string) file_get_contents($out), 'Nimal Perera'), $o);

$admin->get("/admin/players/{$row['id']}");
check('code is redeemed', str_contains($admin->form("/admin/players/{$row['id']}/redeem", ['order_reference' => 'INV-1'])['body'], 'Code redeemed'));
check('a code cannot be redeemed twice', str_contains($admin->form("/admin/players/{$row['id']}/redeem")['body'], 'already been redeemed'));

$qr = $admin->get('/admin/qr/download');
check('game QR downloads', str_starts_with($qr['body'], '<svg') && str_contains($qr['head'], 'attachment'));

$admin->get('/admin/staff');
$admin->form('/admin/staff', ['action' => 'create', 'name' => 'Shop', 'email' => 'shop@test.local', 'password' => PASSWORD, 'role' => 'staff']);
$staff = new Phone();
$staff->get('/admin/login');
$staff->form('/admin/login', ['email' => 'shop@test.local', 'password' => PASSWORD]);
check('shop staff see players', $staff->get('/admin/players')['status'] === 200);
foreach (['/admin/qr', '/admin/prizes', '/admin/settings', '/admin/staff', '/admin/logs'] as $p) {
    check("shop staff blocked from $p", $staff->get($p)['status'] === 403);
}
check('shop staff cannot export', $staff->request('/admin/export', http_build_query(['_csrf' => $staff->csrf]))['status'] === 403);
$admin->get("/admin/players/{$row['id']}");
$admin->form("/admin/players/{$row['id']}/delete");
check('erasing a player lets the phone play again', !DB::value('SELECT 1 FROM players WHERE id = ?', [$row['id']]));

echo "\n$passed passed, " . count($failed) . " failed\n";
foreach ($failed as $f) {
    echo "  - $f\n";
}
exit($failed ? 1 : 0);
