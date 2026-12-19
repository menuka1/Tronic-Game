<?php
namespace App\Services;

use App\Core\Database as DB;
use App\Core\RateLimiter;
use App\Core\UserError;
use App\Core\Validator;

/**
 * Player details -> spins -> discount code. Outcomes are chosen here on the
 * server; the wheel in the browser only animates the result it is given.
 *
 * $device is ['cookie' => id, 'stored' => id, 'fingerprint' => string]. Browsers do not
 * expose hardware or network card ids, so these three plus the IP are what can be used.
 */
final class GameService
{
    public const SHOPS = ['3dshop' => ['3DSHOP.LK', '3DS'], 'pcb' => ['PCB.LK', 'PCB'], 'makerspace' => ['MAKERSPACE.LK', 'MS']];
    public const TYPES = ['student' => 'School name', 'undergraduate' => 'University name', 'worker' => 'Workplace name'];

    private static function hashes(array $device): array
    {
        return [
            'device_hash' => Crypto::index('d:' . $device['cookie']),
            'device2_hash' => Crypto::index('d:' . $device['stored']),
            'fingerprint_hash' => Crypto::index('f:' . $device['fingerprint']),
            'ip_hash' => Crypto::index(client_ip()),
        ];
    }

    /** The player this very phone already registered, if any (matched by its saved id). */
    public static function playerForDevice(array $device): ?array
    {
        $h = self::hashes($device);
        return DB::one(
            'SELECT * FROM players WHERE device_hash IN (?, ?) OR device2_hash IN (?, ?) ORDER BY id DESC LIMIT 1',
            [$h['device_hash'], $h['device2_hash'], $h['device_hash'], $h['device2_hash']]
        );
    }

    public static function assertMayPlay(array $device): void
    {
        if (!SettingsService::bool('game_open')) {
            throw new UserError('The game is closed at the moment.');
        }
        if (SettingsService::bool('test_mode') || !SettingsService::bool('device_block')) {
            return;
        }
        $reason = null;
        if (self::playerForDevice($device)) {
            $reason = 'device';
        } elseif (SettingsService::bool('network_block')) {
            $h = self::hashes($device);
            if (DB::value('SELECT 1 FROM players WHERE fingerprint_hash = ? AND ip_hash = ? LIMIT 1', [$h['fingerprint_hash'], $h['ip_hash']])) {
                $reason = 'network';
            }
        }
        if ($reason !== null) {
            AuditService::event('blocked', $reason);
            throw new UserError('This phone has already played. Each person can play only once.');
        }
    }

    /** Sri Lankan mobile in the form 07XXXXXXXX, or null. */
    public static function mobile(string $input): ?string
    {
        $digits = preg_replace('/[\s()-]/', '', $input);
        return preg_match('/^(?:\+?94|0)(7\d{8})$/', $digits, $m) ? '0' . $m[1] : null;
    }

    /** Creates the player. Returns the player id. */
    public static function register(array $input, array $device): int
    {
        $d = Validator::check($input, [
            'type' => 'required|in:' . implode(',', array_keys(self::TYPES)),
            'organisation' => 'required|min:2|max:120',
            'name' => 'required|min:2|max:100',
            'mobile' => 'required|max:20',
            'email' => 'required|email|max:190',
            'shop' => 'required|in:' . implode(',', array_keys(self::SHOPS)),
        ], ['type' => 'Who you are', 'organisation' => 'School, university or workplace', 'name' => 'Name', 'mobile' => 'Mobile number']);
        $mobile = self::mobile($d['mobile']) ?? throw new UserError('Enter a mobile number like 07X XXX XXXX.');
        $email = mb_strtolower($d['email']);
        if (empty($input['consent'])) {
            throw new UserError('Please accept the terms and privacy notice.');
        }

        // One registration at a time per phone, so double taps cannot make two games.
        $lock = 'reg:' . substr(Crypto::index('d:' . $device['cookie']), 0, 40);
        DB::value('SELECT GET_LOCK(?, 10)', [$lock]);
        try {
            self::assertMayPlay($device);
            $mobileHash = Crypto::index($mobile);
            $emailHash = Crypto::index($email);
            $used = DB::value('SELECT 1 FROM players WHERE mobile_hash = ? OR email_hash = ?', [$mobileHash, $emailHash]);
            if ($used && SettingsService::bool('test_mode')) {
                // Test entries may repeat a number; a random hash keeps the unique keys satisfied.
                $mobileHash = Crypto::index('test:' . bin2hex(random_bytes(16)));
                $emailHash = Crypto::index('test:' . bin2hex(random_bytes(16)));
            } elseif ($used) {
                AuditService::event('blocked', 'mobile or email');
                throw new UserError('This mobile number or email has already played.');
            }
            return DB::insert('players', [
                'player_type' => $d['type'],
                'shop' => $d['shop'],
                'name_enc' => Crypto::encrypt($d['name']),
                'organisation_enc' => Crypto::encrypt($d['organisation']),
                'mobile_enc' => Crypto::encrypt($mobile),
                'email_enc' => Crypto::encrypt($email),
                'mobile_hash' => $mobileHash,
                'email_hash' => $emailHash,
                'consent_at' => now(),
            ] + self::hashes($device));
        } catch (\PDOException $e) {
            // The unique keys settle two phones using the same number at once.
            if (DB::isDuplicate($e)) {
                throw new UserError('This mobile number or email has already played.');
            }
            throw $e;
        } finally {
            DB::value('SELECT RELEASE_LOCK(?)', [$lock]);
        }
    }

    /** Weighted random choice; prizes that reached their limit drop out. Caller is in a transaction. */
    private static function draw(): int
    {
        $prizes = array_values(array_filter(
            DB::all('SELECT * FROM prizes ORDER BY percent FOR UPDATE'),
            fn($p) => $p['weight'] > 0 && ($p['max_hits'] == 0 || $p['hits'] < $p['max_hits'])
        ));
        $total = (int) array_sum(array_map(fn($p) => (int) round($p['weight'] * 100), $prizes));
        if ($total < 1) {
            return 0;
        }
        $pick = random_int(1, $total);
        foreach ($prizes as $p) {
            $pick -= (int) round($p['weight'] * 100);
            if ($pick <= 0) {
                break;
            }
        }
        // Test spins must not use up the limited prizes.
        if (!SettingsService::bool('test_mode')) {
            DB::q('UPDATE prizes SET hits = hits + 1 WHERE percent = ?', [$p['percent']]);
        }
        return (int) $p['percent'];
    }

    public static function spin(int $playerId): array
    {
        return DB::transaction(function () use ($playerId) {
            $player = DB::one('SELECT * FROM players WHERE id = ? FOR UPDATE', [$playerId]);
            if (!$player || $player['best_percent'] !== null) {
                throw new UserError('You have no spins left.');
            }
            $allowed = max(1, SettingsService::int('spins_per_player'));
            $number = (int) $player['spins_used'] + 1;
            $percent = self::draw();
            DB::insert('spins', ['player_id' => $playerId, 'spin_no' => $number, 'percent' => $percent]);
            DB::update('players', ['spins_used' => $number], 'id = ?', [$playerId]);
            if ($number >= $allowed || $percent === 100) {
                self::issueCode($playerId);
            }
            return ['percent' => $percent] + self::state($playerId);
        });
    }

    /** The player keeps the best spin. The code carries shop, first name and player id. */
    private static function issueCode(int $playerId): void
    {
        $player = DB::one('SELECT shop, name_enc FROM players WHERE id = ?', [$playerId]);
        $best = (int) DB::value('SELECT MAX(percent) FROM spins WHERE player_id = ?', [$playerId]);
        $best = max($best, SettingsService::int('minimum_percent'));
        $code = null;
        if ($best > 0) {
            $first = strtok(Crypto::decrypt($player['name_enc']), ' ');
            $name = substr(preg_replace('/[^A-Z]/', '', strtoupper((string) $first)), 0, 8) ?: 'USER';
            // The random tail stops anyone guessing other people's codes.
            $code = self::SHOPS[$player['shop']][1] . "-$name-" . str_pad((string) $playerId, 5, '0', STR_PAD_LEFT) . '-' . self::random(4);
        }
        DB::update('players', [
            'best_percent' => $best,
            'code_enc' => $code ? Crypto::encrypt($code) : null,
            'code_hash' => $code ? Crypto::index($code) : null,
            'code_expires_at' => date('Y-m-d H:i:s', time() + 86400 * max(1, SettingsService::int('code_valid_days'))),
        ], 'id = ?', [$playerId]);
    }

    private static function random(int $length): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0/O/1/I
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $out;
    }

    /** What the game screen needs about one player. */
    public static function state(int $playerId): array
    {
        $p = DB::one('SELECT * FROM players WHERE id = ?', [$playerId]);
        $spins = array_map('intval', array_column(DB::all('SELECT percent FROM spins WHERE player_id = ? ORDER BY spin_no', [$playerId]), 'percent'));
        $allowed = max(1, SettingsService::int('spins_per_player'));
        return [
            'test' => SettingsService::bool('test_mode'),
            'shop' => $p['shop'],
            'shop_name' => self::SHOPS[$p['shop']][0],
            'spins' => $spins,
            'spins_left' => $p['best_percent'] === null ? max(0, $allowed - count($spins)) : 0,
            'finished' => $p['best_percent'] !== null,
            'best' => $p['best_percent'] === null ? ($spins ? max($spins) : 0) : (int) $p['best_percent'],
            'code' => Crypto::decrypt($p['code_enc']),
            'expires' => $p['code_expires_at'] ? dt($p['code_expires_at'], 'd M Y') : '',
            'terms' => SettingsService::get('offer_terms'),
            'phone' => SettingsService::get('contact_phone'),
        ];
    }

    public static function limit(string $action, int $max, int $seconds): void
    {
        RateLimiter::enforce("$action:" . client_ip(), $max, $seconds);
    }
}
