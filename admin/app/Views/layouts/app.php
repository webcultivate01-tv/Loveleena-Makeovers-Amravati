<?php
/**
 * Main authenticated layout: sidebar + content area.
 * @var string $content  @var string $title
 */
$active   = $active   ?? '';
$csrfTok  = $csrf ?? ($_SESSION['csrf'] ?? '');
$meName   = \App\Core\Auth::name();

// Sidebar alert dots. Cached for 20 seconds (cleared on any
// form submit) instead of a couple of queries on every click.
$nav = \App\Core\Auth::check() ? panel_cache('admin_nav', 20, static function (): array {
    return [
        'unreadEnquiries' => (new \App\Models\Lead())->countUnread(),
    ];
}) : [];

$unreadEnquiries = $nav['unreadEnquiries'] ?? 0;

// Pull and clear any one-shot flash messages.
$flashes = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);

// Back arrow: every page below a section's landing page (a detail page, an
// invoice, a receipt …) gets one at the top-left, unless it draws its own.
// The fallback is the section landing page, used when there is no history.
$reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
if (BASE_PATH !== '' && strpos($reqPath, BASE_PATH) === 0) {
    $reqPath = substr($reqPath, strlen(BASE_PATH));
}
$segments  = array_values(array_filter(explode('/', trim($reqPath, '/')), 'strlen'));
$showBack  = count($segments) > 1 && strpos((string) $content, 'back-arrow') === false;
$backTo    = url('/' . ($segments[0] ?? ''));

/** Mark a nav link active. */
$is = static fn(string $key): string => $active === $key ? ' is-active' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'Admin') ?> — <?= e(APP_NAME) ?></title>
  <link rel="icon" type="image/png" href="<?= asset('img/favicon.png') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Great+Vibes&display=swap" media="print" onload="this.media='all'">
  <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Great+Vibes&display=swap"></noscript>
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="app">
  <div class="mobile-topbar">
    <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
    <a class="topbar__profile" href="<?= url('/account') ?>" title="My Account">
      <span><?= e($meName) ?></span>
        <span class="avatar avatar--lg"><?= e(strtoupper(substr($meName, 0, 1))) ?></span>
    </a>
  </div>
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <aside class="sidebar" id="sidebar">
    <div class="sidebar__top">
      <div class="sidebar__brand">
        <span class="brand-mark" aria-hidden="true">L</span>
        <span class="sidebar__brandtext">
          <span class="brand-word">Loveleena</span>
          <small>Beauty Parlor &middot; Admin</small>
        </span>
      </div>

      <nav class="sidebar__nav">
        <a class="nav-item<?= $is('dashboard') ?>" href="<?= url('/') ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
          Dashboard
        </a>
        <a class="nav-item<?= $is('enquiries') ?>" href="<?= url('/enquiries') ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><path d="M22 6l-10 7L2 6"/></svg>
          Enquiry Management
          <?php if ($unreadEnquiries > 0): ?>
            <span class="nav-dot" title="<?= (int) $unreadEnquiries ?> new enquir<?= $unreadEnquiries === 1 ? 'y' : 'ies' ?>"></span>
          <?php endif; ?>
        </a>

        <a class="nav-item<?= $is('media') ?>" href="<?= url('/media') ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
          Media Management
        </a>

        <a class="nav-item<?= $is('categories') ?>" href="<?= url('/categories') ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>
          Category Management
        </a>

        <a class="nav-item<?= $is('reports') ?>" href="<?= url('/reports') ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><line x1="8" y1="18" x2="8" y2="14"/><line x1="12" y1="18" x2="12" y2="11"/><line x1="16" y1="18" x2="16" y2="15"/></svg>
          Reports
        </a>

        <a class="nav-item<?= $is('account') ?>" href="<?= url('/account') ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
          My Account
        </a>

          <a class="nav-item<?= $is('settings') ?>" href="<?= url('/settings') ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/><circle cx="9" cy="6" r="2" fill="#fff"/><circle cx="15" cy="12" r="2" fill="#fff"/><circle cx="8" cy="18" r="2" fill="#fff"/></svg>
            Settings
          </a>
      </nav>
    </div>

    <div class="sidebar__user">
      <div class="user-card">
        <span class="avatar avatar--lg"><?= e(strtoupper(substr($meName, 0, 1))) ?></span>
        <div class="user-card__meta">
          <span class="user-card__name"><?= e($meName) ?></span>
          <span class="role-badge role-badge--admin">Admin</span>
        </div>
      </div>
      <form method="post" action="<?= url('/logout') ?>">
        <input type="hidden" name="csrf" value="<?= e($csrfTok) ?>">
        <button type="submit" class="signout-btn" title="Sign out" aria-label="Sign out">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        </button>
      </form>
    </div>
  </aside>

  <header class="topbar">
    <nav class="topbar__nav">
      <a class="topbar__link<?= $is('dashboard') ?>" href="<?= url('/') ?>">Dashboard</a>
      <a class="topbar__link<?= $is('enquiries') ?>" href="<?= url('/enquiries') ?>">Enquiries</a>
      <a class="topbar__link<?= $is('media') ?>" href="<?= url('/media') ?>">Media</a>
      <a class="topbar__link<?= $is('categories') ?>" href="<?= url('/categories') ?>">Categories</a>
      <a class="topbar__link<?= $is('reports') ?>" href="<?= url('/reports') ?>">Reports</a>
      <a class="topbar__link<?= $is('account') ?>" href="<?= url('/account') ?>">My Account</a>
      <a class="topbar__link<?= $is('settings') ?>" href="<?= url('/settings') ?>">Settings</a>
    </nav>
    <div style="display:flex;align-items:center;gap:10px">
      <a class="topbar__profile" href="<?= url('/account') ?>" title="My Account">
        <span><?= e($meName) ?></span>
        <span class="avatar avatar--lg"><?= e(strtoupper(substr($meName, 0, 1))) ?></span>
      </a>
    </div>
  </header>

  <main class="main">
    <?php if (!empty($flashes)): ?>
      <div class="flash-stack">
        <?php foreach ($flashes as $f): ?>
          <div class="alert alert--<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($showBack): ?>
      <div class="back-bar">
        <a class="back-arrow" data-back href="<?= e($backTo) ?>" aria-label="Go back" title="Back">&larr;</a>
      </div>
    <?php endif; ?>

    <?= $content ?>
  </main>

  <script>
    // Back arrow: return to the page the user came from; with no usable
    // history (opened in a new tab, bookmark) the link's own href is used.
    document.querySelectorAll('[data-back]').forEach(function (a) {
      a.addEventListener('click', function (ev) {
        var ref = document.referrer;
        if (history.length > 1 && ref && ref.indexOf(location.origin) === 0 && ref !== location.href) {
          ev.preventDefault();
          history.back();
        }
      });
    });
  </script>
  <script src="<?= asset('js/fast-nav.js') ?>"></script>
  <script src="<?= asset('js/sidebar.js') ?>"></script>
  <script src="<?= asset('js/live-filter.js') ?>"></script>
  <script src="<?= asset('js/select-down.js') ?>"></script>
  <script src="<?= asset('js/password-toggle.js') ?>"></script>
</body>
</html>
