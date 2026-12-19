<?php
namespace App\Services;

use App\Core\Database as DB;
use App\Core\UserError;

final class InstallService
{
    public static function checkPassword(string $password): void
    {
        if (strlen($password) < 10 || strlen($password) > 72 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            throw new UserError('Password must be 10 to 72 characters and include letters and numbers.');
        }
    }

    public static function createAdmin(string $name, string $email, string $password, string $role): void
    {
        self::checkPassword($password);
        try {
            DB::insert('admins', ['name' => $name, 'email' => mb_strtolower($email), 'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'role' => $role]);
        } catch (\PDOException $e) {
            if (DB::isDuplicate($e)) {
                throw new UserError('That email already has an account.');
            }
            throw $e;
        }
    }

    public static function hasSuperAdmin(): bool
    {
        try {
            return (bool) DB::value("SELECT 1 FROM admins WHERE role = 'super_admin' LIMIT 1");
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1146) { // table not created yet
                return false;
            }
            throw $e;
        }
    }

    public static function migrate(): void
    {
        DB::pdo()->exec('CREATE TABLE IF NOT EXISTS migrations (name VARCHAR(120) PRIMARY KEY, applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP)');
        $done = array_column(DB::all('SELECT name FROM migrations'), 'name');
        foreach (glob(BASE_PATH . '/database/migrations/*.sql') as $file) {
            if (in_array(basename($file), $done, true)) {
                continue;
            }
            $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents($file));
            foreach (preg_split('/;\s*(\r?\n|$)/', $sql) as $statement) {
                if (trim($statement) !== '') {
                    DB::pdo()->exec($statement);
                }
            }
            DB::insert('migrations', ['name' => basename($file)]);
        }
    }

    public static function install(string $email, string $password, string $name = 'Super Administrator'): void
    {
        Crypto::key(); // fail early if DATA_KEY is missing
        self::migrate();
        if (DB::value("SELECT 1 FROM admins WHERE role = 'super_admin' LIMIT 1")) {
            throw new UserError('A super administrator already exists.');
        }
        self::createAdmin($name, $email, $password, 'super_admin');
    }
}
