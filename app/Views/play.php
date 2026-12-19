<div class="art" aria-hidden="true">
  <!-- 3D printer -->
  <svg class="float f1" viewBox="0 0 100 100"><path d="M15 15h70v70H15z M15 30h70 M50 30v18 M42 48h16l-8 10z M30 85V72h40v13 M38 72l12-12 12 12" /></svg>
  <!-- circuit board -->
  <svg class="float f2" viewBox="0 0 100 100"><path d="M10 10h80v80H10z M25 25h20v20H25z M45 35h20l10 10v30 M35 45v25h20 M70 20h10" /><circle cx="75" cy="80" r="5"/><circle cx="60" cy="70" r="5"/></svg>
  <!-- chip -->
  <svg class="float f3" viewBox="0 0 100 100"><path d="M28 28h44v44H28z M38 28V12 M50 28V12 M62 28V12 M38 88V72 M50 88V72 M62 88V72 M28 38H12 M28 50H12 M28 62H12 M88 38H72 M88 50H72 M88 62H72" /></svg>
  <!-- robot -->
  <svg class="float f4" viewBox="0 0 100 100"><path d="M25 35h50v40H25z M50 35V18 M15 48v16 M85 48v16 M38 75v12 M62 75v12 M38 63h24" /><circle cx="50" cy="14" r="5"/><circle cx="40" cy="50" r="5"/><circle cx="60" cy="50" r="5"/></svg>
  <!-- gear -->
  <svg class="float f5" viewBox="0 0 100 100"><path d="M43 8h14l2 12 10 5 11-7 9 11-8 9 3 10 12 3v14l-13 2-4 9 7 11-11 9-9-8-10 3-3 12H39l-2-13-9-4-11 7-9-11 8-9-3-10-12-3V43l13-2 4-9-7-11 11-9 9 8 9-4z"/><circle cx="50" cy="50" r="15"/></svg>
</div>

<button type="button" id="sound" class="sound" aria-pressed="true">🔊</button>

<header class="game-head">
  <img class="logo-main" src="<?= asset('images/logos/tronic.png') ?>" alt="TRONIC.LK" width="220">
  <h1>SCAN · SPIN · <span>WIN</span></h1>
</header>

<main class="stage">
  <?php if ($test): ?><p class="alert alert-info">Test mode is on: you can play again and again.</p><?php endif ?>
  <p id="error" class="alert alert-error" role="alert" hidden></p>

  <section class="panel" data-screen="loading"><p>Loading…</p></section>

  <section class="panel" data-screen="closed" hidden>
    <h2>Sorry</h2>
    <p id="closed-message"></p>
  </section>

  <section class="panel" data-screen="who" hidden>
    <h2>Who are you?</h2>
    <div class="choices">
      <button type="button" class="choice" data-type="student"><b>🎒</b>Student</button>
      <button type="button" class="choice" data-type="undergraduate"><b>🎓</b>Undergraduate</button>
      <button type="button" class="choice" data-type="worker"><b>💼</b>Worker</button>
    </div>
  </section>

  <section class="panel" data-screen="org" hidden>
    <h2 id="org-title">School name</h2>
    <form id="org-form">
      <input name="organisation" minlength="2" maxlength="120" required autocomplete="organization">
      <button class="btn btn-lg">Next</button>
    </form>
  </section>

  <section class="panel" data-screen="details" hidden>
    <h2>Your details</h2>
    <form id="details-form">
      <label>Name<input name="name" required minlength="2" maxlength="100" autocomplete="name"></label>
      <label>Mobile number<input name="mobile" type="tel" required maxlength="20" placeholder="07X XXX XXXX" autocomplete="tel" pattern="^(\+?94|0)[\s]?7[0-9\s]{8,11}$"></label>
      <label>Email<input name="email" type="email" required maxlength="190" autocomplete="email"></label>
      <label class="check"><input type="checkbox" name="consent" required> <span>I agree to the <a href="<?= url('/terms') ?>" target="_blank">terms</a> and <a href="<?= url('/privacy') ?>" target="_blank">privacy notice</a>, and that TRONIC.LK may contact me about this offer.</span></label>
      <button class="btn btn-lg">Next</button>
    </form>
  </section>

  <section class="panel" data-screen="shop" hidden>
    <h2>Choose your shop</h2>
    <p class="muted">Pick one. Your discount is for this shop only.</p>
    <div class="shops">
      <?php foreach (\App\Services\GameService::SHOPS as $key => [$name]): ?>
        <button type="button" class="shop" data-shop="<?= e($key) ?>">
          <img src="<?= asset("images/logos/$key.png") ?>" alt="<?= e($name) ?>">
          <span><?= e($offers[$key]) ?></span>
        </button>
      <?php endforeach ?>
    </div>
  </section>

  <section class="panel wheel-panel" data-screen="wheel" hidden>
    <img id="shop-logo" class="shop-logo" src="" alt="">
    <div class="wheel-wrap">
      <div class="pointer" aria-hidden="true"></div>
      <svg id="wheel" viewBox="-105 -105 210 210" role="img" aria-label="Prize wheel: 20%, 40%, 60%, 80%, 100% free and try again"></svg>
    </div>
    <p id="spin-message" class="spin-message" role="status"></p>
    <ul id="spin-list" class="spin-list"></ul>
    <button type="button" id="spin" class="btn btn-lg btn-spin">SPIN</button>
    <p class="muted small">Your best spin is your discount. Each prize has a different chance.</p>
  </section>

  <section class="panel result" data-screen="result" hidden>
    <img id="result-logo" class="shop-logo" src="" alt="">
    <p id="result-title" class="result-title"></p>
    <p id="result-percent" class="percent"></p>
    <p id="result-code" class="reward-code"></p>
    <p id="result-help" class="muted"></p>
    <button type="button" id="copy" class="btn btn-ghost">Copy code</button>
    <p id="result-terms" class="muted small"></p>
    <button type="button" id="again" class="btn" hidden>Play again (test)</button>
  </section>
</main>

<canvas id="confetti" aria-hidden="true"></canvas>
<noscript><p class="alert alert-error">JavaScript is needed to play.</p></noscript>
