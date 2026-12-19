<form class="card" method="post" action="<?= url('/admin/login') ?>">
  <h1>Admin sign in</h1>
  <?= csrf_field() ?>
  <label>Email<input type="email" name="email" required autocomplete="username"></label>
  <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
  <button class="btn">Sign in</button>
</form>
