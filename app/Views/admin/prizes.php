<?php
$total = array_sum(array_map(fn($r) => (float) $r['weight'], $rows)) ?: 1;
// Chance that a player's final discount is exactly each value (best of N spins, limits ignored).
$below = 0;
$final = [];
foreach ($rows as $r) {
    $upTo = $below + $r['weight'] / $total;
    $final[$r['percent']] = $upTo ** $spins - $below ** $spins;
    $below = $upTo;
}
if ($minimum > 0 && isset($final[$minimum])) {
    $final[$minimum] += $final[0];
    $final[0] = 0;
}
?>
<form class="card table-wrap" method="post">
  <?= csrf_field() ?>
  <table>
    <thead><tr><th>Wheel</th><th>Chance weight</th><th>Per spin</th><th>Players who end with it (<?= (int) $spins ?> spins)</th><th>Limit of hits (0 = none)</th><th>Hits so far</th></tr></thead>
    <?php foreach ($rows as $r): $p = (int) $r['percent']; ?>
      <tr><th><?= $p ? "$p%" : 'Try again' ?></th>
        <td><input type="number" step="0.01" min="0" max="1000" name="weight[<?= $p ?>]" value="<?= e((float) $r['weight']) ?>" required></td>
        <td><?= number_format($r['weight'] * 100 / $total, 2) ?>%</td>
        <td><?= number_format($final[$p] * 100, 2) ?>%</td>
        <td><input type="number" min="0" name="max[<?= $p ?>]" value="<?= (int) $r['max_hits'] ?>" required></td>
        <td><?= num($r['hits']) ?></td></tr>
    <?php endforeach ?>
  </table>
  <button class="btn">Save chances</button>
  <p class="muted small">A bigger weight means a more frequent result. A prize that reaches its limit stops appearing. Set a limit on 80% and 100% so free jobs cannot exceed your budget.</p>
</form>
