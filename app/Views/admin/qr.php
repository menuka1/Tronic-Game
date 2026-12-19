<section class="card narrow center">
  <p><img src="<?= url('/admin/qr/download', ['show' => 1]) ?>" alt="QR code that opens the game" style="width:260px;border-radius:12px"></p>
  <p><code><?= e($link) ?></code></p>
  <a class="btn" href="<?= url('/admin/qr/download') ?>">Download for printing (SVG)</a>
  <p class="muted small">This one code is for every poster and card. Anyone who opens it can play once per phone, mobile number and email.
  The address comes from APP_URL: check it is your live https address before printing.</p>
</section>
