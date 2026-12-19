<form class="card narrow" method="post">
  <?= csrf_field() ?>
  <label>Current password<input type="password" name="current" required autocomplete="current-password"></label>
  <label>New password (10+ characters, letters and numbers)<input type="password" name="password" required minlength="10" maxlength="72" autocomplete="new-password"></label>
  <button class="btn">Change password</button>
</form>
