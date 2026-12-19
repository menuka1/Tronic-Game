<div class="card table-wrap"><table>
  <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last login</th><th></th></tr></thead>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td><td><?= $r['role'] === 'super_admin' ? 'Super admin' : 'Shop staff' ?></td><td><?= e($r['status']) ?></td><td><?= dt($r['last_login_at']) ?></td>
      <td><?php if ((int) $r['id'] !== \App\Core\Auth::id()): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-ghost btn-sm" name="action" value="<?= $r['status'] === 'active' ? 'disable' : 'enable' ?>"><?= $r['status'] === 'active' ? 'Disable' : 'Enable' ?></button></form><?php endif ?></td></tr>
  <?php endforeach ?>
</table></div>
<form class="card narrow" method="post">
  <h3>Add staff</h3>
  <?= csrf_field() ?><input type="hidden" name="action" value="create">
  <label>Name<input name="name" required maxlength="100"></label>
  <label>Email<input type="email" name="email" required></label>
  <label>Temporary password<input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
  <label>Role<select name="role"><option value="staff">Shop staff (view players, redeem codes)</option><option value="super_admin">Super admin</option></select></label>
  <button class="btn">Create</button>
</form>
