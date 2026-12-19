<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database as DB;
use App\Core\UserError;
use App\Core\Validator;
use App\Services\AuditService;
use App\Services\InstallService;
use App\Services\QrService;
use App\Services\SettingsService;

final class SystemController
{
    public function qr(): string
    {
        return view('admin/qr', ['title' => 'Game QR code', 'link' => full_url('/scan')], 'layouts/admin');
    }

    public function qrDownload(): void
    {
        header('Content-Type: image/svg+xml');
        if (input('show') !== '1') {
            header('Content-Disposition: attachment; filename="spin-and-win-qr.svg"');
        }
        echo QrService::svg(full_url('/scan'), 12);
        exit;
    }

    public function prizes(): string
    {
        return view('admin/prizes', [
            'title' => 'Prizes and chances',
            'rows' => DB::all('SELECT * FROM prizes ORDER BY percent'),
            'spins' => max(1, SettingsService::int('spins_per_player')),
            'minimum' => SettingsService::int('minimum_percent'),
        ], 'layouts/admin');
    }

    public function savePrizes(): void
    {
        $changes = [];
        foreach (DB::all('SELECT percent FROM prizes') as $row) {
            $p = $row['percent'];
            $weight = (string) ($_POST['weight'][$p] ?? '');
            $max = (string) ($_POST['max'][$p] ?? '');
            if (!is_numeric($weight) || $weight < 0 || $weight > 1000 || !ctype_digit($max)) {
                throw new UserError('Chances and limits must be zero or positive numbers.');
            }
            $changes[$p] = ['weight' => round((float) $weight, 2), 'max_hits' => (int) $max];
        }
        if (array_sum(array_column($changes, 'weight')) <= 0) {
            throw new UserError('At least one prize needs a chance above zero.');
        }
        foreach ($changes as $percent => $data) {
            DB::update('prizes', $data, 'percent = ?', [$percent]);
        }
        AuditService::admin('prizes.update', $changes);
        flash('success', 'Chances saved.');
        redirect('/admin/prizes');
    }

    public function settings(): string
    {
        return view('admin/settings', ['title' => 'Game settings'], 'layouts/admin');
    }

    public function saveSettings(): void
    {
        foreach (SettingsService::DEFINITIONS as $key => [$label, $type]) {
            $value = $type === 'bool' ? (!empty($_POST[$key]) ? '1' : '0') : mb_substr(input($key), 0, 255);
            if ($type === 'int' && (!ctype_digit($value) || (int) $value > 1000)) {
                throw new UserError("$label must be a whole number.");
            }
            if ($value !== SettingsService::get($key)) {
                SettingsService::set($key, $value);
                AuditService::admin('settings.update', "$key=$value");
            }
        }
        flash('success', 'Settings saved.');
        redirect('/admin/settings');
    }

    public function staff(): string
    {
        return view('admin/staff', ['title' => 'Staff accounts', 'rows' => DB::all('SELECT * FROM admins ORDER BY role, name')], 'layouts/admin');
    }

    public function staffAction(): void
    {
        if (input('action') === 'create') {
            $d = Validator::check($_POST, ['name' => 'required|max:100', 'email' => 'required|email|max:190', 'password' => 'required', 'role' => 'required|in:staff,super_admin']);
            InstallService::createAdmin($d['name'], $d['email'], $d['password'], $d['role']);
            AuditService::admin('staff.create', $d['email']);
        } else {
            $id = (int) input('id');
            if ($id === Auth::id()) {
                throw new UserError('You cannot change your own account here.');
            }
            $status = input('action') === 'enable' ? 'active' : 'disabled';
            DB::q('UPDATE admins SET status = ?, session_version = session_version + 1 WHERE id = ?', [$status, $id]);
            AuditService::admin("staff.$status", '#' . $id);
        }
        flash('success', 'Saved.');
        redirect('/admin/staff');
    }

    public function logs(): string
    {
        $page = max(1, (int) input('page', '1'));
        return view('admin/logs', [
            'title' => 'Activity log',
            'page' => $page,
            'total' => (int) DB::value('SELECT COUNT(*) FROM admin_activity_logs'),
            'rows' => DB::all('SELECT l.*, a.email FROM admin_activity_logs l LEFT JOIN admins a ON a.id = l.admin_id ORDER BY l.id DESC LIMIT 50 OFFSET ?', [($page - 1) * 50]),
        ], 'layouts/admin');
    }
}
