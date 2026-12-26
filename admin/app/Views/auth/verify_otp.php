<?php /** @var string $csrf  @var array $urls  @var string $email  @var ?string $error  @var bool $sent  @var int $cooldown */ ?>
<div class="auth-card">
  <h1 class="auth-card__title">Enter the code</h1>
  <p class="auth-card__sub">We sent a 6-digit code to <strong><?= e($email) ?></strong>. It is valid for 10 minutes.</p>

  <?php if (IS_LOCAL_ENV && !\App\Core\Mailer::smtpConfigured()): ?>
    <div class="alert alert--error">Email is not set up, so nothing was sent. Fill MAIL_USERNAME and MAIL_PASSWORD in admin/.env. For local testing the code is in admin/storage/mail.log.</div>
  <?php elseif (!empty($sent) && empty($error)): ?>
    <div class="alert alert--success">Code sent. Check your inbox (and spam folder).</div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div class="alert alert--error">
      <?php
      echo match ($error) {
          'wrong'     => 'That code is not correct. Please try again.',
          'wait'      => 'Please wait a minute before requesting another code.',
          'mailfail'  => 'We could not send the email right now. Please try again in a moment.',
          'throttled' => 'Too many codes requested for this account. Please wait a while and try again.',
          default     => 'Enter the 6-digit code from the email.',
      };
      ?>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= e($urls['verify']) ?>" class="form">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

    <label class="form__label" for="otp">6-digit code</label>
    <input class="form__input" type="text" id="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}"
           maxlength="6" autocomplete="one-time-code" placeholder="••••••" required autofocus
           style="letter-spacing:.6em;text-align:center;font-size:1.5rem">

    <button type="submit" class="btn btn--primary btn--block">Verify code</button>
  </form>

  <form method="post" action="<?= e($urls['resend']) ?>" class="form" style="margin-top:.75rem">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <button type="submit" class="btn btn--block" id="resend" <?= $cooldown > 0 ? 'disabled' : '' ?>>
      Resend code<?= $cooldown > 0 ? ' (<span id="cd">' . (int) $cooldown . '</span>s)' : '' ?>
    </button>
  </form>

  <p class="auth-card__foot">
    <a href="<?= e($urls['forgot']) ?>">Use a different email</a> · <a href="<?= e($urls['login']) ?>">Back to sign in</a>
  </p>
</div>
<?php if ($cooldown > 0): ?>
<script>
(function () {
  var left = <?= (int) $cooldown ?>, cd = document.getElementById('cd'), btn = document.getElementById('resend');
  var t = setInterval(function () {
    left--;
    if (left <= 0) { clearInterval(t); btn.disabled = false; btn.textContent = 'Resend code'; }
    else { cd.textContent = left; }
  }, 1000);
})();
</script>
<?php endif; ?>
