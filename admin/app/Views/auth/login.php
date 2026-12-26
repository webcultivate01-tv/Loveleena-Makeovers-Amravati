<?php
/**
 * Admin sign-in.
 *
 * @var string  $csrf
 * @var ?string $error
 * @var bool    $reset
 */
$errorText = match ($error) {
    'invalid' => 'Incorrect email or password.',
    'locked'  => 'Too many failed attempts. Please wait 15 minutes and try again.',
    default   => 'Please fill in both fields.',
};
?>
<main class="portal portal--form">
  <section class="login-box">
    <header class="portal__head">
      <img class="portal__logo" src="<?= e(asset('img/logo.png')) ?>" alt="Loveleena">
      <h1 class="portal__title">Admin login</h1>
      <p class="portal__sub">Enquiries and reports.</p>
    </header>

    <?php if (!empty($reset)): ?>
      <div class="alert alert--success portal__alert">Password updated. Sign in with your new password.</div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
      <div class="alert alert--error"><?= e($errorText) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= url('/login') ?>" class="form" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

      <label class="form__label" for="admin-email">Email</label>
      <input class="form__input js-no-autofill" type="email" id="admin-email" name="email"
             placeholder="you@example.com" required autocomplete="off" value="" readonly>

      <label class="form__label" for="admin-password">Password</label>
      <input class="form__input js-no-autofill" type="password" id="admin-password" name="password"
             placeholder="••••••••" required autocomplete="new-password" value="" readonly>

      <button type="submit" class="btn btn--primary btn--block portal__submit">Sign in</button>
    </form>

    <p class="auth-card__foot"><a href="<?= url('/forgot-password') ?>">Forgot your password?</a></p>
  </section>

  <p class="portal__note">You'll stay signed in for 7 days on this device, until you log out.</p>
</main>

<script>
(function () {
  // Fields start readonly so the browser won't autofill saved credentials;
  // they unlock on focus, and any autofilled value is cleared on load.
  document.querySelectorAll('.js-no-autofill').forEach(function (inp) {
    inp.addEventListener('focus', function () { inp.removeAttribute('readonly'); });
    inp.addEventListener('pointerdown', function () { inp.removeAttribute('readonly'); });
  });
  // Error/success banners clear as soon as the user starts typing, and the
  // ?error= / ?reset= flag is dropped from the URL so a refresh starts clean.
  document.querySelectorAll('.js-no-autofill').forEach(function (inp) {
    inp.addEventListener('input', function () {
      document.querySelectorAll('.login-box .alert, .portal__alert').forEach(function (a) { a.remove(); });
    });
  });
  if (window.history && history.replaceState && /[?&](error|reset)=/.test(location.search)) {
    history.replaceState(null, '', location.pathname);
  }
  window.addEventListener('pageshow', function () {
    document.querySelectorAll('.js-no-autofill').forEach(function (inp) { inp.value = ''; });
    setTimeout(function () {
      document.querySelectorAll('.js-no-autofill').forEach(function (inp) {
        if (document.activeElement !== inp) { inp.value = ''; }
      });
    }, 150);
  });

})();
</script>
