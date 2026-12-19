<?php foreach (take_flashes() as [$type, $msg]): ?>
<div class="alert alert-<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>"><?= e($msg) ?></div>
<?php endforeach ?>
