<?php use App\Services\SettingsService; ?>
<form class="card narrow wide" method="post">
  <?= csrf_field() ?>
  <?php foreach (SettingsService::DEFINITIONS as $key => [$label, $type]): ?>
    <?php if ($type === 'bool'): ?><label class="check"><input type="checkbox" name="<?= e($key) ?>" value="1"<?= SettingsService::bool($key) ? ' checked' : '' ?>> <span><?= e($label) ?></span></label>
    <?php else: ?><label><?= e($label) ?><input type="<?= $type === 'int' ? 'number' : 'text' ?>" name="<?= e($key) ?>" value="<?= e(SettingsService::get($key)) ?>"></label><?php endif ?>
  <?php endforeach ?>
  <button class="btn">Save settings</button>
  <p class="muted small">Network blocking can stop two people with identical phones on the same Wi-Fi. Turn it off at a crowded event if real players are being blocked.</p>
</form>
