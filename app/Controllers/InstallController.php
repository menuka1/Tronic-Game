<?php
namespace App\Controllers;

use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\UserError;
use App\Services\InstallService;

/**
 * Browser setup for hosts without a command line. It exists only while INSTALL_KEY is set
 * in .env and there is no super administrator yet.
 */
final class InstallController
{
    private function guard(): void
    {
        if (strlen((string) config('app.install_key')) < 16 || InstallService::hasSuperAdmin()) {
            throw new HttpException(404, 'Page not found.');
        }
    }

    public function show(): string
    {
        $this->guard();
        return view('pages/install', ['title' => 'Setup'], 'layouts/plain');
    }

    public function run(): void
    {
        $this->guard();
        // Creates the tables first: the attempt limit below needs one of them.
        InstallService::migrate();
        RateLimiter::enforce('install:' . client_ip(), 5, 900);
        if (!hash_equals((string) config('app.install_key'), input('install_key'))) {
            throw new UserError('The installation key is not correct.');
        }
        InstallService::install(input('email'), (string) ($_POST['password'] ?? ''), input('name', 'Super Administrator'));
        flash('success', 'Setup finished. Now delete INSTALL_KEY from .env, then sign in.');
        redirect('/admin/login');
    }
}
