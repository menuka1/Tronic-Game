<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database as DB;
use App\Core\RateLimiter;
use App\Core\UserError;
use App\Services\AuditService;
use App\Services\InstallService;

final class AuthController
{
    public function form(): string
    {
        if (Auth::user()) {
            redirect('/admin');
        }
        return view('admin/login', ['title' => 'Admin sign in'], 'layouts/plain');
    }

    public function login(): void
    {
        $email = mb_strtolower(input('email'));
        $key = "login:$email:" . client_ip();
        if (RateLimiter::tooMany($key, 5) || RateLimiter::tooMany('login-ip:' . client_ip(), 30)) {
            throw new UserError('Too many failed attempts. Please try again in 15 minutes.');
        }
        $admin = DB::one("SELECT id, password_hash FROM admins WHERE email = ? AND status = 'active'", [$email]);
        $hash = $admin['password_hash'] ?? password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
        if (!password_verify((string) ($_POST['password'] ?? ''), $hash) || !$admin) {
            RateLimiter::hit($key, 900);
            RateLimiter::hit('login-ip:' . client_ip(), 900);
            throw new UserError('Incorrect email or password.');
        }
        RateLimiter::clear($key);
        Auth::login((int) $admin['id']);
        AuditService::admin('login');
        redirect('/admin');
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/admin/login');
    }

    public function passwordForm(): string
    {
        return view('admin/password', ['title' => 'Change password'], 'layouts/admin');
    }

    public function password(): void
    {
        $id = Auth::id();
        if (!password_verify((string) ($_POST['current'] ?? ''), (string) DB::value('SELECT password_hash FROM admins WHERE id = ?', [$id]))) {
            throw new UserError('Your current password is not correct.');
        }
        $new = (string) ($_POST['password'] ?? '');
        InstallService::checkPassword($new);
        DB::q('UPDATE admins SET password_hash = ?, session_version = session_version + 1 WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $id]);
        Auth::login($id);
        AuditService::admin('password.change');
        flash('success', 'Password changed.');
        redirect('/admin/password');
    }
}
