<?php
use App\Core\Csrf;
use App\Core\Session;

function config(string $key, mixed $default = null): mixed
{
    static $cache = [];
    [$file, $rest] = array_pad(explode('.', $key, 2), 2, null);
    $cache[$file] ??= require BASE_PATH . "/config/$file.php";
    $value = $cache[$file];
    foreach ($rest === null ? [] : explode('.', $rest) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Path prefix when the app is installed in a sub-directory. */
function base_path_url(): string
{
    return rtrim((string) parse_url((string) config('app.url'), PHP_URL_PATH), '/');
}

function url(string $path = '/', array $query = []): string
{
    $u = base_path_url() . '/' . ltrim($path, '/');
    return $query ? $u . '?' . http_build_query($query) : $u;
}

function full_url(string $path = '/', array $query = []): string
{
    $u = config('app.url') . '/' . ltrim($path, '/');
    return $query ? $u . '?' . http_build_query($query) : $u;
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . $path;
    return url('assets/' . $path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

function redirect(string $path): never
{
    header('Location: ' . (preg_match('~^https?://~', $path) ? $path : url($path)), true, 303);
    exit;
}

function back(string $fallback = '/'): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = parse_url($ref, PHP_URL_HOST);
    $port = parse_url($ref, PHP_URL_PORT);
    if ($ref && $host . ($port ? ":$port" : '') === ($_SERVER['HTTP_HOST'] ?? '')) {
        header('Location: ' . $ref, true, 303);
        exit;
    }
    redirect($fallback);
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = [$type, $message];
}

function take_flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function old(string $key, mixed $default = ''): mixed
{
    return Session::old($key, $default);
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function client_ip(): string
{
    // REMOTE_ADDR only: forwarded headers are client-controlled unless a trusted proxy sets them.
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function num(mixed $n): string
{
    return number_format((float) $n);
}

function money(mixed $n): string
{
    return 'LKR ' . number_format((float) $n, 2);
}

function dt(?string $value, string $format = 'd M Y, H:i'): string
{
    return $value ? date($format, strtotime($value)) : '—';
}

function input(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

/** Request path relative to the application root, without the query string. */
function current_path(): string
{
    $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $base = base_path_url();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    return '/' . trim($path, '/');
}

function wants_json(): bool
{
    return str_starts_with(current_path(), '/api/');
}

function view(string $name, array $data = [], ?string $layout = 'layouts/main'): string
{
    return \App\Core\View::render($name, $data, $layout);
}
