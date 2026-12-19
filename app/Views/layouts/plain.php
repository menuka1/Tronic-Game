<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Spin & Win') ?> | TRONIC.LK</title>
<link rel="icon" href="<?= asset('images/favicon.svg') ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<main class="wrap narrow">
  <p class="center"><img class="logo-main" src="<?= asset('images/logos/tronic.png') ?>" alt="TRONIC.LK"></p>
  <?= \App\Core\View::partial('partials/flashes') ?>
  <?= $content ?>
</main>
</body>
</html>
