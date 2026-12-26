<?php /** @var string $csrf @var array $user */ ?>
<?php
$val = static fn(string $k): string => e($user[$k] ?? '');
?>
<header class="page-head">
  <div>
    <h1 class="page-head__title">My Account</h1>
    <p class="page-head__sub">Manage your profile and sign-in security.</p>
  </div>
</header>

<section class="profile-head">
  <span class="avatar avatar--xl"><?= e(strtoupper(substr($user['name'] ?? '', 0, 1))) ?></span>
  <div>
    <h2 class="profile-head__name"><?= e($user['name'] ?? '') ?></h2>
    <span class="role-badge role-badge--admin">Admin</span>
    <div class="field__hint" style="margin-top:6px"><?= $val('email') ?><?php if (!empty($user['created_at'])): ?> · Member since <?= e(date('M Y', strtotime($user['created_at']))) ?><?php endif; ?></div>
  </div>
</section>

<section class="panel panel--pad">
  <div class="panel__head panel__head--plain">
    <h2 class="panel__title">Profile details</h2>
  </div>
  <form class="form-grid" method="post" action="<?= url('/account/profile') ?>">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

    <p class="form-grid__section">Account</p>
    <div class="field">
      <label class="form__label" for="name">Full name</label>
      <input class="form__input" type="text" id="name" name="name" placeholder="e.g. Tejas Mehar" value="<?= $val('name') ?>" required>
    </div>
    <div class="field">
      <label class="form__label" for="email">Email</label>
      <input class="form__input" type="email" id="email" name="email" placeholder="e.g. name@company.com" value="<?= $val('email') ?>" required>
      <span class="field__hint">This is your sign-in email.</span>
    </div>
    <div>
      <label class="form__label" for="profile_current_password">Current password</label>
      <input class="form__input" type="password" id="profile_current_password" name="current_password" placeholder="Only needed to change the email" autocomplete="current-password">
    </div>

    <p class="form-grid__section">Contact</p>
    <div class="field">
      <label class="form__label" for="phone">Mobile number</label>
      <input class="form__input" type="text" id="phone" name="phone" placeholder="10-digit mobile number" value="<?= $val('phone') ?>" pattern="\d{10}" maxlength="10" inputmode="numeric">
    </div>
    <div class="field">
      <label class="form__label" for="alternate_phone">Alternate mobile</label>
      <input class="form__input" type="text" id="alternate_phone" name="alternate_phone" placeholder="Optional 10-digit alternate number" value="<?= $val('alternate_phone') ?>" pattern="\d{10}" maxlength="10" inputmode="numeric">
    </div>

    <div class="field field--action">
      <button type="submit" class="btn btn--primary">Save changes</button>
    </div>
  </form>
</section>

<section class="panel panel--pad">
  <div class="panel__head panel__head--plain">
    <h2 class="panel__title">Change password</h2>
  </div>

    <form class="form form--row" method="post" action="<?= url('/account/password') ?>">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

      <div class="form--row__field">
        <label class="form__label" for="current_password">Current password</label>
        <input class="form__input" type="password" id="current_password" name="current_password" autocomplete="current-password" required>
      </div>
      <div class="form--row__field">
        <label class="form__label" for="new_password">New password</label>
        <input class="form__input" type="password" id="new_password" name="new_password" placeholder="At least 8 characters" minlength="8" autocomplete="new-password" required>
      </div>
      <div class="form--row__field">
        <label class="form__label" for="confirm_password">Confirm new password</label>
        <input class="form__input" type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter new password" minlength="8" autocomplete="new-password" required>
      </div>
      <button type="submit" class="btn btn--primary">Update password</button>
    </form>
</section>
