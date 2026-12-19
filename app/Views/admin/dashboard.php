<div class="grid stat-grid">
  <?php foreach ($stats as $label => $value): ?><div class="card stat"><b><?= num($value) ?></b><span><?= e($label) ?></span></div><?php endforeach ?>
</div>
<div class="grid cols-2">
  <?php $i = 0; foreach ($charts as $label => $chart): ?>
    <section class="card"><h3><?= e($label) ?></h3><div class="chart-box"><canvas id="chart-<?= $i++ ?>" role="img" aria-label="<?= e($label) ?> chart"></canvas></div></section>
  <?php endforeach ?>
</div>
<script type="application/json" id="chart-data"><?= json_encode($charts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
