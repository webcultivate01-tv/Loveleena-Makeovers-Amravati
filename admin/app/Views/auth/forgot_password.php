<?php /** @var string $csrf  @var array $urls  @var ?string $error */ ?>
<div class="auth-card">
  <h1 class="auth-card__title">Forgot password</h1>
  <p class="auth-card__sub">Please enter your registered email. We'll send a 6-digit code to it.</p>

  <?php if (!empty($error)): ?>
    <div class="alert alert--error">
      <?php
      echo match ($error) {
          'notfound'  => 'This email is not registered.',
          'expired'   => 'That reset session expired. Please enter your email again.',
          'throttled' => 'Too many attempts for this account. Please wait a while and try again.',
          'toomany'   => 'Too many wrong codes. Please request a new code.',
          'mailfail'  => 'We could not send the email right now. Please try again in a moment.',
          default     => 'Please enter a valid email address.',
      };
      ?>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= e($urls['forgot']) ?>" class="form">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

    <label class="form__label" for="email">Email</label>
    <input class="form__input" type="email" id="email" name="email"
           placeholder="you@example.com" required autofocus>

    <button type="submit" class="btn btn--primary btn--block">Send code</button>
  </form>

  <p class="auth-card__foot"><a href="<?= e($urls['login']) ?>">Back to sign in</a></p>
</div>
