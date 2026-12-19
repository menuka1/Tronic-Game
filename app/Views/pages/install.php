<form class="card" method="post" action="<?= url('/install') ?>">
  <h1>Setup</h1>
  <?= csrf_field() ?>
  <label>Installation key (INSTALL_KEY in .env)<input type="password" name="install_key" required></label>
  <label>Your name<input name="name" required maxlength="100"></label>
  <label>Admin email<input type="email" name="email" required></label>
  <label>Admin password (10+ characters, letters and numbers)<input type="password" name="password" required minlength="10" maxlength="72" autocomplete="new-password"></label>
  <button class="btn">Set up</button>
</form>
