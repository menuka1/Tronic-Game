<?php
namespace App\Core;

final class Session
{
    private static array $oldInput = [];

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $secure = str_starts_with((string) config('app.url'), 'https://');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', '7200');
        $dir = BASE_PATH . '/storage/sessions';
        if (is_dir($dir) && is_writable($dir)) {
            session_save_path($dir);
            ini_set('session.gc_probability', '1');
        }
        session_name('tq_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => base_path_url() . '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        if (isset($_SESSION['_last']) && time() - $_SESSION['_last'] > 7200) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['_last'] = time();
        self::$oldInput = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
    }

    public static function flashInput(array $input): void
    {
        unset($input['password'], $input['password_confirm'], $input['current_password'], $input['_csrf'], $input['token']);
        $_SESSION['_old'] = $input;
    }

    public static function old(string $key, mixed $default = ''): mixed
    {
        return self::$oldInput[$key] ?? $default;
    }
}
