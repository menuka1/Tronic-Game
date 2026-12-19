<?php
use App\Core\Auth;
$path = current_path();
$menu = ['/admin' => 'Dashboard', '/admin/players' => 'Players and codes'];
if (Auth::isSuper()) {
    $menu += ['/admin/qr' => 'Game QR code', '/admin/prizes' => 'Prizes and chances', '/admin/settings' => 'Game settings', '/admin/staff' => 'Staff accounts', '/admin/logs' => 'Activity log'];
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($title) ?> | Spin &amp; Win Admin</title>
<link rel="icon" href="<?= asset('images/favicon.svg') ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<div class="admin">
  <nav class="side" id="side">
    <img class="logo-main" src="<?= asset('images/logos/tronic.png') ?>" alt="TRONIC.LK" style="width:100%">
    <h4>Spin &amp; Win</h4>
    <?php foreach ($menu as $href => $label): ?><a href="<?= url($href) ?>"<?= $path === $href ? ' class="on"' : '' ?>><?= e($label) ?></a><?php endforeach ?>
    <h4><?= e(Auth::user()['name']) ?></h4>
    <a href="<?= url('/admin/password') ?>">Change password</a>
    <a href="<?= url('/') ?>">Open the game</a>
    <form method="post" action="<?= url('/admin/logout') ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm">Log out</button></form>
  </nav>
  <main class="admin-main">
    <button class="menu-btn" data-toggle="#side">☰ Menu</button>
    <h1><?= e($title) ?></h1>
    <?= \App\Core\View::partial('partials/flashes') ?>
    <?php if (\App\Services\SettingsService::bool('test_mode')): ?><div class="alert alert-error">TEST MODE is on: repeat players are not blocked. Turn it off under Game settings before the real event.</div><?php endif ?>
    <?= $content ?>
  </main>
</div>
<?php if (!empty($charts)): ?><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script><?php endif ?>
<script src="<?= asset('js/admin.js') ?>"></script>
</body>
</html>
