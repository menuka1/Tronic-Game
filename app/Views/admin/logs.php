<div class="card table-wrap"><table>
  <thead><tr><th>Time</th><th>Who</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
  <?php foreach ($rows as $r): ?><tr><td><?= dt($r['created_at']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['action']) ?></td><td class="small"><?= e($r['details']) ?></td><td><?= e($r['ip']) ?></td></tr><?php endforeach ?>
</table></div>
<?= \App\Core\View::partial('partials/pager', ['page' => $page, 'total' => $total, 'per' => 50]) ?>
