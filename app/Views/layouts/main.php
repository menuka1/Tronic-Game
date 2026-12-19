<?php
$user = \App\Core\Auth::user();
$path = current_path();
$nav = ['/how-it-works' => 'How it works', '/leaderboard' => 'Leaderboard', '/rewards' => 'Rewards', '/contact' => 'Contact'];
if ($user) {
    $nav = ['/dashboard' => 'Dashboard', '/game' => 'Challenges', '/leaderboard' => 'Leaderboard', '/rewards' => 'Rewards', '/achievements' => 'Achievements', '/contact' => 'Contact'];
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'TECH QUEST 2027') ?> | TRONIC.LK</title>
<?php if (!empty($description)): ?><meta name="description" content="<?= e($description) ?>">
<meta property="og:title" content="<?= e($title) ?>"><meta property="og:description" content="<?= e($description) ?>"><meta property="og:type" content="website">
<link rel="canonical" href="<?= e(full_url($path)) ?>"><?php endif ?>
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex"><?php endif ?>
<meta name="theme-color" content="#101820">
<meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
<meta name="base-path" content="<?= e(base_path_url()) ?>">
<link rel="icon" href="<?= asset('images/favicon.svg') ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="topbar">
  <div class="wrap topbar-in">
    <a class="brand" href="<?= url('/') ?>"><b>TRONIC<span>.LK</span></b><small>TECH QUEST 2027</small></a>
    <button class="menu-btn" data-toggle="#nav" aria-label="Menu" aria-expanded="false">☰</button>
    <nav id="nav" class="nav">
      <?php foreach ($nav as $href => $label): ?><a href="<?= url($href) ?>"<?= $path === $href ? ' class="on" aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach ?>
      <?php if ($user): ?>
        <a href="<?= url('/profile') ?>"<?= $path === '/profile' ? ' class="on"' : '' ?>><?= e($user['display_name']) ?></a>
        <form method="post" action="<?= url('/logout') ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm">Log out</button></form>
      <?php else: ?>
        <a href="<?= url('/login') ?>">Log in</a>
        <a class="btn btn-sm" href="<?= url('/activate') ?>">Activate card</a>
      <?php endif ?>
    </nav>
  </div>
</header>
<main id="main" class="wrap">
  <?= \App\Core\View::partial('partials/flashes') ?>
  <?= $content ?>
</main>
<footer class="foot">
  <div class="wrap foot-in">
    <div><b>TRONIC<span>.LK</span></b><p><?= e(\App\Services\SettingsService::get('site_tagline')) ?></p></div>
    <nav>
      <a href="<?= url('/how-it-works') ?>">How it works</a><a href="<?= url('/terms') ?>">Terms</a>
      <a href="<?= url('/privacy') ?>">Privacy</a><a href="<?= url('/contact') ?>">Contact</a>
      <?php if ($user): ?><a href="<?= url('/settings') ?>">Account settings</a><?php endif ?>
    </nav>
  </div>
</footer>
<script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
