<?php
namespace App\Services;

use App\Core\Auth;
use App\Core\Database as DB;

final class AuditService
{
    public static function admin(string $action, mixed $details = null): void
    {
        DB::insert('admin_activity_logs', [
            'admin_id' => Auth::id(),
            'action' => $action,
            'details' => $details === null ? null : mb_substr(is_string($details) ? $details : json_encode($details), 0, 500),
            'ip' => client_ip(),
        ]);
    }

    /** Player-side events. Never put personal data in $details; the IP is stored only as a hash. */
    public static function event(string $type, ?string $details = null): void
    {
        DB::insert('events', ['type' => $type, 'details' => $details, 'ip_hash' => Crypto::index(client_ip())]);
    }
}
