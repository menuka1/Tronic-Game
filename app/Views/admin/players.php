<?php use App\Core\Auth; use App\Services\GameService; ?>
<form class="inline" method="get">
  <input name="q" value="<?= e($q) ?>" placeholder="Code, mobile, email or id" style="min-width:280px">
  <select name="shop"><option value="">All shops</option><?php foreach (GameService::SHOPS as $k => [$n]): ?><option value="<?= e($k) ?>"<?= $shop === $k ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach ?></select>
  <select name="type"><option value="">Everyone</option><?php foreach (array_keys(GameService::TYPES) as $k): ?><option value="<?= e($k) ?>"<?= $type === $k ? ' selected' : '' ?>><?= e(ucfirst($k)) ?></option><?php endforeach ?></select>
  <button class="btn btn-sm">Search</button>
</form>
<p class="muted small">Details are stored encrypted, so search needs the full code, mobile or email. <?= num($total) ?> players.</p>
<div class="card table-wrap"><table>
  <thead><tr><th>#</th><th>Name</th><th>Type / organisation</th><th>Mobile / email</th><th>Shop</th><th>Won</th><th>Code</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $p): ?>
    <tr><td><a href="<?= url('/admin/players/' . $p['id']) ?>">#<?= (int) $p['id'] ?></a></td><td><?= e($p['name']) ?></td>
      <td><?= e(ucfirst($p['player_type'])) ?><br><small><?= e($p['organisation']) ?></small></td>
      <td><?= e($p['mobile']) ?><br><small><?= e($p['email']) ?></small></td>
      <td><?= e(GameService::SHOPS[$p['shop']][0]) ?></td><td><?= $p['best_percent'] === null ? '—' : (int) $p['best_percent'] . '%' ?></td>
      <td><code><?= e($p['code'] ?: '—') ?></code></td><td><span class="badge <?= $p['state'] === 'issued' ? 'badge-ok' : '' ?>"><?= e($p['state']) ?></span></td></tr>
  <?php endforeach ?>
  <?php if (!$rows): ?><tr><td colspan="8" class="muted">No players found.</td></tr><?php endif ?>
  </tbody>
</table></div>
<?= \App\Core\View::partial('partials/pager', ['page' => $page, 'total' => $total, 'per' => 30]) ?>
<?php if (Auth::isSuper()): ?>
<section class="card">
  <h3>Download all players</h3>
  <form class="inline" method="post" action="<?= url('/admin/export') ?>"><?= csrf_field() ?>
    <button class="btn btn-sm" name="format" value="readable" data-confirm="This file contains everyone's personal details in readable form. Download it?">Readable (Excel)</button>
    <button class="btn btn-ghost btn-sm" name="format" value="encrypted">Encrypted backup</button>
  </form>
  <p class="muted small">The encrypted file can only be opened with your DATA_KEY: <code>php bin/decrypt.php encrypted.csv readable.csv</code></p>
</section>
<?php endif ?>
