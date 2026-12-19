<?php
namespace App\Core;

final class Middleware
{
    /** "admin": signed-in staff. "super": super administrator. */
    public static function run(string $name): void
    {
        if (Auth::user() === null) {
            redirect('/admin/login');
        }
        if ($name === 'super' && !Auth::isSuper()) {
            throw new HttpException(403, 'Only the super administrator can do that.');
        }
    }
}
