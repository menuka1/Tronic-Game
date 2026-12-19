<?php
namespace App\Services;

use App\Core\Database as DB;

final class SettingsService
{
    /** key => [label, type, default] */
    public const DEFINITIONS = [
        'game_open' => ['Game is open', 'bool', '1'],
        'test_mode' => ['TEST MODE: everyone can play again and again (turn OFF before the real event)', 'bool', '0'],
        'spins_per_player' => ['Spins per player', 'int', '3'],
        'minimum_percent' => ['Discount given when every spin says "Try again" (0 = none)', 'int', '20'],
        'code_valid_days' => ['Discount code valid for (days)', 'int', '30'],
        'device_block' => ['Phone blocker: stop a phone that has already played', 'bool', '1'],
        'network_block' => ['IP address blocker: also stop the same phone model on the same network (IP)', 'bool', '1'],
        'offer_3dshop' => ['3DSHOP.LK offer text', 'text', '3D printing and 3D modelling'],
        'offer_pcb' => ['PCB.LK offer text', 'text', 'PCB design and prototyping'],
        'offer_makerspace' => ['MAKERSPACE.LK offer text', 'text', 'Maker projects and workshops'],
        'offer_terms' => ['Discount terms shown with the code', 'text', 'One use per code. Not exchangeable for cash. Conditions and maximum value may apply.'],
        'contact_phone' => ['Contact phone shown to winners', 'text', ''],
    ];

    private static ?array $cache = null;

    public static function get(string $key): string
    {
        self::$cache ??= array_column(DB::all('SELECT skey, svalue FROM system_settings'), 'svalue', 'skey');
        return (string) (self::$cache[$key] ?? self::DEFINITIONS[$key][2] ?? '');
    }

    public static function int(string $key): int
    {
        return (int) self::get($key);
    }

    public static function bool(string $key): bool
    {
        return self::get($key) === '1';
    }

    public static function set(string $key, string $value): void
    {
        DB::q('INSERT INTO system_settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = ?', [$key, $value, $value]);
        self::$cache = null;
    }
}
