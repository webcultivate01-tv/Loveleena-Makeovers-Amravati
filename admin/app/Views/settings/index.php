<?php /** @var string $csrf @var array $s @var int $count */
$on = static fn(string $k): string => ($s[$k] ?? '') === '1' ? ' checked' : '';
$social = [
    'instagram' => ['Instagram', 'https://instagram.com/yourpage', '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/>'],
    'facebook'  => ['Facebook', 'https://facebook.com/yourpage', '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>'],
    'whatsapp'  => ['WhatsApp number', '919876543210  (with country code)', '<path d="M3 21l1.6-4.7A9 9 0 1 1 8 19.5z"/><path d="M9 8.5c-.5 3 3.5 7 6.5 6.5l.5-1.5-2-1-1 1c-1.2-.5-2-1.3-2.5-2.5l1-1-1-2z"/>'],
    'linkedin'  => ['LinkedIn', 'https://linkedin.com/company/yourpage', '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-4 0v7h-4v-7a6 6 0 0 1 6-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/>'],
    'youtube'   => ['YouTube', 'https://youtube.com/@yourchannel', '<path d="M22 8.5a3 3 0 0 0-2-2C18 6 12 6 12 6s-6 0-8 .5a3 3 0 0 0-2 2C1.5 10.5 1.5 12 1.5 12s0 1.5.5 3.5a3 3 0 0 0 2 2C6 18 12 18 12 18s6 0 8-.5a3 3 0 0 0 2-2c.5-2 .5-3.5.5-3.5s0-1.5-.5-3.5z"/><path d="M10 9l5 3-5 3z"/>'],
    'x'         => ['X (Twitter)', 'https://x.com/yourhandle', '<path d="M4 4l16 16M20 4L4 20"/>'],
];
?>
<header class="page-head">
  <div>
    <h1 class="page-head__title">Settings</h1>
    <p class="page-head__sub">Control who gets alerted, and what visitors see on your website.</p>
  </div>
</header>

<nav class="set-tabs" role="tablist">
  <button type="button" class="set-tab is-active" data-tab="notifications">Email alerts</button>
  <button type="button" class="set-tab" data-tab="social">Social media</button>
  <button type="button" class="set-tab" data-tab="contact">Contact details</button>
</nav>

<div class="settings">

  <!-- ===== Enquiry alerts ===== -->
  <form class="set-card" id="notifications" data-pane method="post" action="<?= url('/settings') ?>">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="section" value="notifications">
    <div class="set-card__head">
      <span class="set-card__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg></span>
      <div>
        <h2 class="set-card__title">New enquiry alerts</h2>
        <p class="set-card__sub">Choose who receives an email the moment someone submits the website contact form.
          <strong><?= (int) $count ?> recipient<?= $count === 1 ? '' : 's' ?></strong> right now.</p>
      </div>
    </div>

    <?php if (!\App\Core\Mailer::smtpConfigured()): ?>
      <div class="alert alert--error">Email is not set up yet, so no alerts or thank-you emails can be sent. Fill MAIL_USERNAME and MAIL_PASSWORD in admin/.env.</div>
    <?php endif; ?>

    <label class="set-row">
      <span class="set-row__text"><b>Admins</b><small>Email every admin account</small></span>
      <span class="switch"><input type="checkbox" name="notify_admins" value="1"<?= $on('notify_admins') ?>><i></i></span>
    </label>
    <label class="set-row">
      <span class="set-row__text"><b>Confirmation to the visitor</b><small>Send a thank-you email to the person who enquired</small></span>
      <span class="switch"><input type="checkbox" name="notify_visitor_ack" value="1"<?= $on('notify_visitor_ack') ?>><i></i></span>
    </label>

    <div class="set-field">
      <label class="form__label" for="notify_add">Additional email addresses</label>
      <div class="mail-add">
        <input class="form__input" type="text" id="notify_add" name="notify_add" placeholder="sales@company.com" autocomplete="off">
        <button type="submit" class="btn btn--primary">Add</button>
      </div>
      <span class="field__hint">Every new enquiry is also emailed to the addresses below.</span>
      <?php $extra = \App\Models\Setting::parseEmails($s['notify_extra']); ?>
      <?php if ($extra): ?>
        <ul class="mail-list">
          <?php foreach ($extra as $mail): ?>
            <li><span><?= e($mail) ?></span>
              <button type="submit" class="btn btn--sm" name="remove" value="<?= e($mail) ?>" aria-label="Remove <?= e($mail) ?>">Remove</button></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>

    <div class="set-card__foot"><button type="submit" class="btn btn--primary">Save alerts</button></div>
  </form>

  <!-- ===== Social media ===== -->
  <form class="set-card" id="social" data-pane method="post" action="<?= url('/settings') ?>">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="section" value="social">
    <div class="set-card__head">
      <span class="set-card__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" y1="13.5" x2="15.4" y2="17.5"/><line x1="15.4" y1="6.5" x2="8.6" y2="10.5"/></svg></span>
      <div>
        <h2 class="set-card__title">Social media</h2>
        <p class="set-card__sub">These icons appear in the website footer. Leave a field empty to hide that icon.</p>
      </div>
    </div>

    <div class="set-grid">
      <?php foreach ($social as $key => [$label, $ph, $path]): ?>
        <div class="set-field set-field--icon">
          <label class="form__label" for="social_<?= e($key) ?>"><?= e($label) ?></label>
          <div class="input-ic">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $path ?></svg>
            <input class="form__input" type="text" id="social_<?= e($key) ?>" name="social_<?= e($key) ?>" value="<?= e($s['social_' . $key]) ?>" placeholder="<?= e($ph) ?>" autocomplete="off">
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="set-card__foot"><button type="submit" class="btn btn--primary">Save social links</button></div>
  </form>

  <!-- ===== Contact details ===== -->
  <form class="set-card" id="contact" data-pane method="post" action="<?= url('/settings') ?>">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="section" value="contact">
    <div class="set-card__head">
      <span class="set-card__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6-7-11a7 7 0 0 1 14 0c0 5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
      <div>
        <h2 class="set-card__title">Website contact details</h2>
        <p class="set-card__sub">Shown in the website footer and on the Contact page. Empty fields keep the website's built-in value.</p>
      </div>
    </div>

    <div class="set-grid">
      <div class="set-field">
        <label class="form__label" for="contact_phone">Phone</label>
        <input class="form__input" type="text" id="contact_phone" name="contact_phone" value="<?= e($s['contact_phone']) ?>" placeholder="+91 98765 43210">
      </div>
      <div class="set-field">
        <label class="form__label" for="contact_email">Email</label>
        <input class="form__input" type="email" id="contact_email" name="contact_email" value="<?= e($s['contact_email']) ?>" placeholder="info@company.com">
      </div>
      <div class="set-field set-field--wide">
        <label class="form__label" for="contact_address">Address</label>
        <input class="form__input" type="text" id="contact_address" name="contact_address" value="<?= e($s['contact_address']) ?>" placeholder="Office address">
      </div>
      <div class="set-field set-field--wide">
        <label class="form__label" for="contact_hours">Working hours</label>
        <input class="form__input" type="text" id="contact_hours" name="contact_hours" value="<?= e($s['contact_hours']) ?>" placeholder="Mon - Sat, 10:00 AM - 6:00 PM">
      </div>
    </div>

    <div class="set-card__foot"><button type="submit" class="btn btn--primary">Save contact details</button></div>
  </form>
</div>

<script>
(function () {
  var tabs = document.querySelectorAll('.set-tab'), panes = document.querySelectorAll('[data-pane]');
  function show(id) {
    if (!document.getElementById(id)) id = 'notifications';
    tabs.forEach(function (t) { t.classList.toggle('is-active', t.dataset.tab === id); });
    panes.forEach(function (p) { p.hidden = p.id !== id; });
  }
  tabs.forEach(function (t) { t.addEventListener('click', function () { history.replaceState(null, '', '#' + t.dataset.tab); show(t.dataset.tab); }); });
  show(location.hash.slice(1));
})();
</script>
