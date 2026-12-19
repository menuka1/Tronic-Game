<?php
namespace App\Controllers\Admin;

use App\Core\Database as DB;
use App\Core\HttpException;
use App\Core\UserError;
use App\Services\AuditService;
use App\Services\Crypto;
use App\Services\ExportService;
use App\Services\GameService;

final class PlayerController
{
    public function dashboard(): string
    {
        $v = fn(string $sql) => (int) DB::value($sql);
        $days = [];
        for ($i = 13; $i >= 0; $i--) {
            $days[] = date('Y-m-d', strtotime("-$i days"));
        }
        $daily = array_column(DB::all('SELECT DATE(created_at) AS d, COUNT(*) AS n FROM players WHERE created_at >= ? GROUP BY d', [$days[0]]), 'n', 'd');
        $group = fn(string $sql, array $names = []) => [
            'labels' => array_map(fn($r) => $names[$r['k']] ?? $r['k'], $rows = DB::all($sql)),
            'values' => array_map(fn($r) => (int) $r['n'], $rows),
            'type' => 'bar',
        ];
        return view('admin/dashboard', [
            'title' => 'Dashboard',
            'stats' => [
                'QR scans' => $v("SELECT COUNT(*) FROM events WHERE type = 'scan'"),
                'Players' => $v('SELECT COUNT(*) FROM players'),
                'Codes issued' => $v('SELECT COUNT(*) FROM players WHERE code_hash IS NOT NULL'),
                'Codes redeemed' => $v('SELECT COUNT(*) FROM players WHERE redeemed_at IS NOT NULL'),
                'Blocked repeat tries' => $v("SELECT COUNT(*) FROM events WHERE type = 'blocked'"),
            ],
            'charts' => [
                'Players per day' => ['labels' => array_map(fn($d) => date('d M', strtotime($d)), $days), 'values' => array_map(fn($d) => (int) ($daily[$d] ?? 0), $days), 'type' => 'line'],
                'Discounts won' => $group("SELECT CONCAT(best_percent, '%') AS k, COUNT(*) AS n FROM players WHERE best_percent IS NOT NULL GROUP BY best_percent ORDER BY best_percent"),
                'Shop chosen' => $group('SELECT shop AS k, COUNT(*) AS n FROM players GROUP BY shop', array_map(fn($s) => $s[0], GameService::SHOPS)),
                'Who played' => $group('SELECT player_type AS k, COUNT(*) AS n FROM players GROUP BY player_type'),
            ],
        ], 'layouts/admin');
    }

    /** Decrypts one row for display. */
    private static function open(array $p): array
    {
        foreach (['name', 'organisation', 'mobile', 'email', 'code'] as $field) {
            $p[$field] = Crypto::decrypt($p["{$field}_enc"]);
        }
        $p['state'] = match (true) {
            $p['redeemed_at'] !== null => 'redeemed',
            $p['best_percent'] === null => 'spinning',
            $p['code'] === '' => 'no prize',
            $p['code_expires_at'] < now() => 'expired',
            default => 'issued',
        };
        return $p;
    }

    public function index(): string
    {
        $q = input('q');
        $shop = input('shop');
        $type = input('type');
        $page = max(1, (int) input('page', '1'));
        $where = [];
        $params = [];
        if ($q !== '') {
            // Data is encrypted, so only exact matches are possible: code, mobile, email or id.
            $mobile = GameService::mobile($q);
            $where[] = '(p.code_hash = ? OR p.mobile_hash = ? OR p.email_hash = ? OR p.id = ?)';
            array_push($params, Crypto::index(strtoupper($q)), Crypto::index($mobile ?? $q), Crypto::index(mb_strtolower($q)), ctype_digit($q) && strlen($q) < 9 ? (int) $q : 0);
        }
        if (isset(GameService::SHOPS[$shop])) {
            $where[] = 'p.shop = ?';
            $params[] = $shop;
        }
        if (isset(GameService::TYPES[$type])) {
            $where[] = 'p.player_type = ?';
            $params[] = $type;
        }
        $filter = $where ? implode(' AND ', $where) : '1=1';
        $from = 'FROM players p';
        return view('admin/players', [
            'title' => 'Players and codes',
            'q' => $q, 'shop' => $shop, 'type' => $type, 'page' => $page,
            'total' => (int) DB::value("SELECT COUNT(*) $from WHERE $filter", $params),
            'rows' => array_map(self::open(...), DB::all("SELECT p.* $from WHERE $filter ORDER BY p.id DESC LIMIT 30 OFFSET ?", [...$params, ($page - 1) * 30])),
        ], 'layouts/admin');
    }

    private function find(string $id): array
    {
        $p = DB::one('SELECT p.*, a.name AS staff FROM players p LEFT JOIN admins a ON a.id = p.redeemed_by WHERE p.id = ?', [(int) $id]);
        if (!$p) {
            throw new HttpException(404, 'Player not found.');
        }
        return self::open($p);
    }

    public function show(string $id): string
    {
        $p = $this->find($id);
        AuditService::admin('player.view', '#' . $p['id']);
        return view('admin/player', [
            'title' => 'Player #' . $p['id'],
            'p' => $p,
            'spins' => array_column(DB::all('SELECT percent FROM spins WHERE player_id = ? ORDER BY spin_no', [$p['id']]), 'percent'),
        ], 'layouts/admin');
    }

    public function redeem(string $id): void
    {
        $reference = mb_substr(input('order_reference'), 0, 80);
        DB::transaction(function () use ($id, $reference) {
            $p = DB::one('SELECT code_hash, code_expires_at, redeemed_at FROM players WHERE id = ? FOR UPDATE', [(int) $id]);
            $problem = match (true) {
                !$p || $p['code_hash'] === null => 'There is no code to redeem.',
                $p['redeemed_at'] !== null => 'This code has already been redeemed.',
                $p['code_expires_at'] < now() => 'This code has expired.',
                default => null,
            };
            if ($problem !== null) {
                throw new UserError($problem);
            }
            DB::update('players', ['redeemed_at' => now(), 'redeemed_by' => \App\Core\Auth::id(), 'order_reference' => $reference ?: null], 'id = ?', [(int) $id]);
        });
        AuditService::admin('code.redeem', '#' . (int) $id);
        flash('success', 'Code redeemed.');
        redirect('/admin/players/' . (int) $id);
    }

    /** Erases a player so that the phone and number can play again. */
    public function delete(string $id): void
    {
        $p = $this->find($id);
        DB::q('DELETE FROM players WHERE id = ?', [$p['id']]);
        AuditService::admin('player.delete', '#' . $p['id']);
        flash('success', 'Player erased. That phone and number can play again.');
        redirect('/admin/players');
    }

    /** "readable" is decrypted; "encrypted" needs DATA_KEY and bin/decrypt.php. */
    public function export(): void
    {
        $encrypted = input('format') === 'encrypted';
        $rows = DB::all('SELECT * FROM players ORDER BY id');
        AuditService::admin('players.export', ($encrypted ? 'encrypted ' : 'readable ') . count($rows));
        $fields = ['name', 'organisation', 'mobile', 'email', 'code'];
        $out = array_map(function ($p) use ($encrypted, $fields) {
            $row = [$p['id'], $p['created_at'], $p['player_type'], $p['shop']];
            foreach ($fields as $f) {
                $row[] = $encrypted ? (string) $p["{$f}_enc"] : Crypto::decrypt($p["{$f}_enc"]);
            }
            return [...$row, $p['best_percent'], $p['code_expires_at'], $p['redeemed_at'], $p['order_reference']];
        }, $rows);
        ExportService::csv(
            'players-' . ($encrypted ? 'encrypted-' : '') . date('Ymd-Hi') . '.csv',
            ['Id', 'Played', 'Type', 'Shop', 'Name', 'Organisation', 'Mobile', 'Email', 'Code', 'Discount %', 'Code expires', 'Redeemed', 'Order reference'],
            $out
        );
    }
}
