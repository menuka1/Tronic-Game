<?php
/** @var int $page @var int $total @var int $per */
$pages = max(1, (int) ceil($total / $per));
$query = array_filter($_GET, 'is_string');
if ($pages > 1): ?>
<nav class="pager" aria-label="Pages">
  <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= e(url(current_path(), ['page' => $page - 1] + $query)) ?>">← Previous</a><?php endif ?>
  <span class="muted">Page <?= (int) $page ?> of <?= $pages ?></span>
  <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= e(url(current_path(), ['page' => $page + 1] + $query)) ?>">Next →</a><?php endif ?>
</nav>
<?php endif ?>
