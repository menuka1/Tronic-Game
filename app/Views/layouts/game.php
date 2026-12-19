<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title) ?> | TRONIC.LK</title>
<meta name="description" content="Scan, spin the wheel and win a discount at 3DSHOP.LK, PCB.LK or MAKERSPACE.LK.">
<meta name="theme-color" content="#101820">
<meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
<meta name="base-path" content="<?= e(base_path_url()) ?>">
<link rel="icon" href="<?= asset('images/favicon.svg') ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="game">
<?= $content ?>
<script src="<?= asset('js/audio.js') ?>" defer></script>
<script src="<?= asset('js/game.js') ?>" defer></script>
</body>
</html>
