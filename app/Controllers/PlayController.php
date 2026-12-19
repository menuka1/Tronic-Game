<?php
namespace App\Controllers;

use App\Core\UserError;
use App\Services\AuditService;
use App\Services\GameService;
use App\Services\SettingsService;

/** The game is one page; these JSON actions move it along. */
final class PlayController
{
    private const COOKIE = 'tq_did';

    /** Long-lived id for this phone, so one person cannot play again after closing the browser. */
    private function cookieId(): string
    {
        $id = $_COOKIE[self::COOKIE] ?? '';
        if (!is_string($id) || !preg_match('/^[a-f0-9]{32}$/', $id)) {
            $id = bin2hex(random_bytes(16));
            $_COOKIE[self::COOKIE] = $id;
        }
        setcookie(self::COOKIE, $id, [
            'expires' => time() + 86400 * 365, 'path' => base_path_url() . '/', 'httponly' => true, 'samesite' => 'Lax',
            'secure' => str_starts_with((string) config('app.url'), 'https://'),
        ]);
        return $id;
    }

    public function page(): string
    {
        $this->cookieId();
        return view('play', [
            'title' => 'Scan, spin and win',
            'test' => SettingsService::bool('test_mode'),
            'offers' => [
                '3dshop' => SettingsService::get('offer_3dshop'),
                'pcb' => SettingsService::get('offer_pcb'),
                'makerspace' => SettingsService::get('offer_makerspace'),
            ],
        ], 'layouts/game');
    }

    /** Target of the printed QR code: counts the scan, then shows the game. */
    public function scan(): void
    {
        AuditService::event('scan');
        redirect('/');
    }

    private function body(): array
    {
        $in = json_decode((string) file_get_contents('php://input', false, null, 0, 5000), true);
        if (!is_array($in)) {
            json_out(['ok' => false, 'error' => 'Bad request.'], 400);
        }
        return $in;
    }

    private function device(array $in): array
    {
        $cookie = $this->cookieId();
        $stored = is_string($in['device'] ?? null) && preg_match('/^[a-f0-9]{32}$/', $in['device']) ? $in['device'] : $cookie;
        $print = is_string($in['fingerprint'] ?? null) ? substr($in['fingerprint'], 0, 200) : '';
        // With no fingerprint, use the cookie id so unrelated phones never match each other.
        return ['cookie' => $cookie, 'stored' => $stored, 'fingerprint' => $print !== '' ? $print : $cookie];
    }

    /** Where this visitor is: finished or unfinished game, or a new one. */
    public function state(): void
    {
        $in = $this->body();
        $device = $this->device($in);
        $id = $_SESSION['player'] ?? null;
        $test = SettingsService::bool('test_mode');
        $player = $id ? ['id' => $id] : ($test ? null : GameService::playerForDevice($device));
        if ($player && \App\Core\Database::value('SELECT 1 FROM players WHERE id = ?', [$player['id']])) {
            $_SESSION['player'] = (int) $player['id'];
            json_out(['ok' => true, 'step' => 'wheel', 'game' => GameService::state((int) $player['id']), 'device' => $device['stored']]);
        }
        unset($_SESSION['player']);
        // Tell someone who may not play before they type anything.
        try {
            GameService::assertMayPlay($device);
        } catch (UserError $e) {
            json_out(['ok' => true, 'step' => 'closed', 'message' => $e->getMessage(), 'device' => $device['stored']]);
        }
        json_out(['ok' => true, 'step' => 'who', 'device' => $device['stored']]);
    }

    /** Test mode only: forget the finished game so the next one can start. */
    public function again(): void
    {
        if (!SettingsService::bool('test_mode')) {
            throw new UserError('Each person can play only once.');
        }
        unset($_SESSION['player']);
        json_out(['ok' => true]);
    }

    public function register(): void
    {
        // Generous, because a whole venue can share one network address.
        GameService::limit('register', 200, 900);
        $in = $this->body();
        $id = GameService::register(array_map(fn($v) => is_scalar($v) ? (string) $v : '', $in), $this->device($in));
        session_regenerate_id(true);
        $_SESSION['player'] = $id;
        json_out(['ok' => true, 'game' => GameService::state($id)]);
    }

    public function spin(): void
    {
        GameService::limit('spin', 300, 900);
        if (empty($_SESSION['player'])) {
            throw new UserError('Start the game again.');
        }
        json_out(['ok' => true, 'game' => GameService::spin((int) $_SESSION['player'])]);
    }
}
