<?php
namespace App\Core;

/** Staff accounts only; players have no login. */
final class Auth
{
    private static array|null|false $user = false;

    public static function user(): ?array
    {
        if (self::$user !== false) {
            return self::$user;
        }
        self::$user = null;
        if (empty($_SESSION['admin'])) {
            return null;
        }
        $row = Database::one('SELECT id, name, email, role, status, session_version FROM admins WHERE id = ?', [$_SESSION['admin']]);
        if (!$row || $row['status'] !== 'active' || (int) $row['session_version'] !== (int) ($_SESSION['sv'] ?? -1)) {
            unset($_SESSION['admin']);
            return null;
        }
        return self::$user = $row;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int) $u['id'] : null;
    }

    public static function isSuper(): bool
    {
        return (self::user()['role'] ?? '') === 'super_admin';
    }

    public static function login(int $id): void
    {
        session_regenerate_id(true);
        unset($_SESSION['_csrf']);
        $_SESSION['admin'] = $id;
        $_SESSION['sv'] = (int) Database::value('SELECT session_version FROM admins WHERE id = ?', [$id]);
        self::$user = false;
        Database::q('UPDATE admins SET last_login_at = NOW() WHERE id = ?', [$id]);
    }

    public static function logout(): void
    {
        unset($_SESSION['admin'], $_SESSION['sv'], $_SESSION['_csrf']);
        session_regenerate_id(true);
        self::$user = null;
    }
}
