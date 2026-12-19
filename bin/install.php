<?php
// Usage: php bin/install.php --email=you@example.com [--password=...] [--name="Your Name"]
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/bootstrap/app.php';

use App\Services\InstallService;

$opt = getopt('', ['email:', 'password:', 'name:']);
if (strlen((string) config('app.data_key')) !== 64) {
    exit("Set DATA_KEY in .env first. Make it with:  php -r \"echo bin2hex(random_bytes(32));\"\n");
}
if (empty($opt['email'])) {
    exit("Usage: php bin/install.php --email=you@example.com [--password=...] [--name=\"Your Name\"]\n");
}
$generated = empty($opt['password']);
$password = $generated ? 'Tq7-' . bin2hex(random_bytes(9)) : $opt['password'];
try {
    InstallService::install($opt['email'], $password, $opt['name'] ?? 'Super Administrator');
} catch (App\Core\UserError $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
echo "Installed. Super admin: {$opt['email']}\n";
if ($generated) {
    echo "Generated password (shown once): $password\n";
}
echo 'Admin panel: ' . full_url('/admin') . "\n";
