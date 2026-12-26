<?php
/**
 * Central configuration.
 *
 * On Hostinger hPanel: hPanel -> Databases -> create a MySQL database + user,
 * attach the user to the database with All Privileges, then paste the exact
 * names below. Hostinger prefixes them with your account ID, e.g.
 *   DB name : u123456789_admin
 *   DB user : u123456789_admin
 * DB_HOST stays 'localhost' and DB_PORT stays '3306' for Hostinger.
 */

declare(strict_types=1);

// ---- Credentials (database + email) ----
// All secrets live in admin/.env (gitignored, blocked from the web). Copy
// .env.example -> .env and fill it in, locally and again on the live server
// (it won't come through git).
require __DIR__ . '/env.php';

// ---- App ----
define('APP_NAME', 'Loveleena CRM');

// Base URL path where the panel lives (no trailing slash).
// The CRM sits in the website's /admin folder, so this resolves to '/admin'
// (auto-detected from where this folder lives under the web root).
// To force a fixed value instead, just replace the block below with e.g.
//   define('BASE_PATH', '');
if (!defined('BASE_PATH')) {
    // Derive the base from where the admin folder really lives under the web root,
    // not from SCRIPT_NAME, which varies by server and can break asset URLs.
    $docRoot  = str_replace('\\', '/', rtrim((string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\'));
    $adminDir = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    if ($docRoot !== '' && strpos($adminDir, $docRoot) === 0) {
        $base = substr($adminDir, strlen($docRoot));
    } else {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/admin/index.php');
        $base   = rtrim(dirname($script), '/');
    }
    define('BASE_PATH', $base === '/' ? '' : $base);
}

// ---- Session / security ----
define('SESSION_NAME', 'loveena_admin_sess');
define('SESSION_LIFETIME', 60 * 60 * 24 * 7); // stay logged in for 7 days

// Auto-detect local (XAMPP) vs live server, same idea as BASE_PATH above,
// so DEBUG/SECURE_COOKIES don't need to be remembered/flipped on deploy.
if (!defined('IS_LOCAL_ENV')) {
    $httpHost = $_SERVER['HTTP_HOST'] ?? '';
    // The Host header is chosen by the client, so the connection itself must
    // also come from this machine before debug mode is allowed.
    $fromHere = PHP_SAPI === 'cli' || in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    define('IS_LOCAL_ENV', $fromHere && preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$/', $httpHost) === 1);
}

// True only over HTTPS on the live server (Hostinger's free SSL covers this).
define('SECURE_COOKIES', !IS_LOCAL_ENV);

// Show errors while building locally; silenced automatically on the live server.
define('DEBUG', IS_LOCAL_ENV);

if (DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// Every date()/strtotime() call (attendance timestamps included) is
// computed in IST, regardless of the server's own system timezone.
date_default_timezone_set('Asia/Kolkata');

// ---- Tiny view helpers ----

/**
 * Tiny per-session cache for data that is shown on every page but rarely
 * changes (sidebar alert counters, profile photo flag, permissions). It saves
 * a dozen database round-trips per click. Entries expire after $ttl seconds
 * and are wiped on any form submit (see index.php), so a user's own changes
 * show up immediately.
 */
function panel_cache(string $key, int $ttl, callable $compute)
{
    $now = time();
    if (isset($_SESSION['_pc'][$key]) && $_SESSION['_pc'][$key]['t'] + $ttl >= $now) {
        return $_SESSION['_pc'][$key]['v'];
    }
    $value = $compute();
    $_SESSION['_pc'][$key] = ['t' => $now, 'v' => $value];
    return $value;
}

/** Escape output for safe HTML. Use everywhere you print user data. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Build a URL inside the panel: url('/login') -> '/admin/login'. */
function url(string $path = '/'): string
{
    return BASE_PATH . '/' . ltrim($path, '/');
}

/**
 * Build a URL to a static asset: asset('css/admin.css').
 * Appends the file's mtime as a cache-busting query string so edits show up
 * immediately instead of serving a stale, browser-cached copy.
 */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = __DIR__ . '/../assets/' . $path;
    $v    = is_file($file) ? '?v=' . filemtime($file) : '';

    return BASE_PATH . '/assets/' . $path . $v;
}

/**
 * Render an inline SVG ring/donut chart for the dashboard overview cards.
 *
 * $segments: list of ['value' => float, 'color' => '#hex'], zero-value
 * segments are skipped. $centerHtml is placed in the middle of the ring —
 * caller is responsible for escaping anything dynamic inside it.
 */
function donut_svg(array $segments, string $centerHtml = '', int $size = 132, int $stroke = 16): string
{
    $r    = ($size - $stroke) / 2;
    $cx   = $size / 2;
    $circumference = 2 * M_PI * $r;

    $visible = array_values(array_filter($segments, static fn(array $s): bool => $s['value'] > 0));
    $total   = array_sum(array_column($segments, 'value'));
    $gap     = count($visible) > 1 ? 2.5 : 0;

    $svg = '<svg class="donut__ring" viewBox="0 0 ' . $size . ' ' . $size . '" width="' . $size . '" height="' . $size . '" aria-hidden="true">'
         . '<circle cx="' . $cx . '" cy="' . $cx . '" r="' . $r . '" fill="none" stroke="#eef1f6" stroke-width="' . $stroke . '"/>';

    if ($total > 0) {
        $offset = 0.0;
        foreach ($visible as $seg) {
            $len  = ($seg['value'] / $total) * $circumference;
            $dash = max($len - $gap, 0.5);
            $svg .= '<circle cx="' . $cx . '" cy="' . $cx . '" r="' . $r . '" fill="none" stroke="' . e((string) $seg['color'])
                  . '" stroke-width="' . $stroke . '" stroke-linecap="round"'
                  . ' stroke-dasharray="' . round($dash, 2) . ' ' . round($circumference - $dash, 2) . '"'
                  . ' stroke-dashoffset="' . round(-$offset, 2) . '"'
                  . ' transform="rotate(-90 ' . $cx . ' ' . $cx . ')"/>';
            $offset += $len;
        }
    }

    $svg .= '</svg>';

    return '<div class="donut" style="width:' . $size . 'px;height:' . $size . 'px">' . $svg
         . '<div class="donut__center">' . $centerHtml . '</div></div>';
}

/**
 * Render a simple inline SVG column chart for dashboard trend cards.
 *
 * $points: ordered list of ['label' => string, 'value' => float]. Bars scale
 * to the tallest value in the set; a zero value still draws a thin stub so
 * its label has something to anchor to.
 */
function bars_svg(array $points, string $color = '#6366f1', int $width = 280, int $height = 100): string
{
    $count = count($points);
    if ($count === 0) {
        return '';
    }

    $max    = max(1.0, (float) max(array_column($points, 'value')));
    $padTop = 14;
    $padBot = 20;
    $chartH = $height - $padTop - $padBot;
    $gap    = 8;
    $barW   = max(4, ($width - ($gap * ($count - 1))) / $count);

    $svg = '<svg class="bars" viewBox="0 0 ' . $width . ' ' . $height . '" width="100%" height="' . $height
         . '" preserveAspectRatio="none" aria-hidden="true">';
    foreach ($points as $i => $p) {
        $x = $i * ($barW + $gap);
        $h = max(2, ($p['value'] / $max) * $chartH);
        $y = $padTop + ($chartH - $h);
        $tip = (string) ($p['tip'] ?? ($p['label'] . ': ' . $p['value']));
        $svg .= '<g class="bars__col"><title>' . e($tip) . '</title>'
              . '<rect class="bars__hit" x="' . round($x - $gap / 2, 1) . '" y="0" width="' . round($barW + $gap, 1)
              . '" height="' . $height . '" fill="transparent"/>'
              . '<rect class="bars__bar" x="' . round($x, 1) . '" y="' . round($y, 1) . '" width="' . round($barW, 1)
              . '" height="' . round($h, 1) . '" rx="3" fill="' . e($color) . '"/>'
              . '<text class="bars__value" x="' . round($x + $barW / 2, 1) . '" y="' . round(max(10, $y - 4), 1)
              . '" text-anchor="middle">' . e((string) $p['value']) . '</text></g>';
        $svg .= '<text x="' . round($x + $barW / 2, 1) . '" y="' . ($height - 4)
              . '" text-anchor="middle" class="bars__label">' . e((string) $p['label']) . '</text>';
    }
    $svg .= '</svg>';

    return '<div class="bars-wrap">' . $svg . '</div>';
}

/**
 * Inline SVG line+area chart with a hover dot/value per point (used for the
 * month view of the enquiry trend). $points: ['label','value','tip'?].
 */
function line_svg(array $points, string $color = '#6366f1', int $width = 900, int $height = 190): string
{
    $count = count($points);
    if ($count < 2) {
        return '';
    }
    $max   = max(1.0, (float) max(array_column($points, 'value')));
    $padL = 8; $padR = 8; $padT = 22; $padB = 22;
    $cw    = $width - $padL - $padR;
    $ch    = $height - $padT - $padB;
    $step  = $cw / ($count - 1);
    $every = $count > 16 ? 2 : 1;

    $xy = [];
    foreach ($points as $i => $p) {
        $xy[$i] = [$padL + $i * $step, $padT + $ch - ($p['value'] / $max) * $ch];
    }
    $line = implode(' ', array_map(static fn($c) => round($c[0], 1) . ',' . round($c[1], 1), $xy));
    $base = $padT + $ch;
    $area = $line . ' ' . round($padL + $cw, 1) . ',' . $base . ' ' . $padL . ',' . $base;

    $svg = '<svg class="linechart" viewBox="0 0 ' . $width . ' ' . $height . '" width="100%" aria-hidden="true">'
         . '<line x1="' . $padL . '" y1="' . $base . '" x2="' . ($padL + $cw) . '" y2="' . $base . '" stroke="#e2e8f0"/>'
         . '<polygon points="' . $area . '" fill="' . e($color) . '" opacity="0.12"/>'
         . '<polyline points="' . $line . '" fill="none" stroke="' . e($color) . '" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>';
    foreach ($points as $i => $p) {
        [$x, $y] = $xy[$i];
        $tip = (string) ($p['tip'] ?? ($p['label'] . ': ' . $p['value']));
        $svg .= '<g class="bars__col"><title>' . e($tip) . '</title>'
              . '<rect x="' . round($x - $step / 2, 1) . '" y="0" width="' . round($step, 1) . '" height="' . $height . '" fill="transparent"/>'
              . '<circle class="linechart__dot" cx="' . round($x, 1) . '" cy="' . round($y, 1) . '" r="4.5" fill="' . e($color) . '" stroke="#fff" stroke-width="2"/>'
              . '<text class="bars__value" x="' . round($x, 1) . '" y="' . round(max(12, $y - 10), 1) . '" text-anchor="middle">' . e((string) $p['value']) . '</text></g>';
        if ($i % $every === 0) {
            $svg .= '<text x="' . round($x, 1) . '" y="' . ($height - 6) . '" text-anchor="middle" class="bars__label">' . e((string) $p['label']) . '</text>';
        }
    }
    return '<div class="bars-wrap">' . $svg . '</svg></div>';
}

/**
 * Render a simple inline SVG line+area sparkline for dashboard trend cards.
 * $values: ordered list of numbers (oldest first). Needs at least 2 points.
 */
function sparkline_svg(array $values, string $color = '#059669', int $width = 280, int $height = 60): string
{
    $count = count($values);
    if ($count < 2) {
        return '';
    }

    $max   = max(1.0, (float) max($values));
    $min   = min(0.0, (float) min($values));
    $range = max(1.0, $max - $min);
    $stepX = $width / ($count - 1);

    $pts = [];
    foreach ($values as $i => $v) {
        $x = $i * $stepX;
        $y = $height - (($v - $min) / $range) * $height;
        $pts[] = round($x, 1) . ',' . round($y, 1);
    }
    $polyline = implode(' ', $pts);
    $areaPts  = $polyline . ' ' . $width . ',' . $height . ' 0,' . $height;

    return '<svg class="sparkline" viewBox="0 0 ' . $width . ' ' . $height . '" width="100%" height="' . $height
         . '" preserveAspectRatio="none" aria-hidden="true">'
         . '<polygon points="' . $areaPts . '" fill="' . e($color) . '" opacity="0.12"/>'
         . '<polyline points="' . $polyline . '" fill="none" stroke="' . e($color)
         . '" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>'
         . '</svg>';
}

/** Seconds -> readable duration, e.g. 9030 -> "2h 30m". Zero shows as "0m". */
function format_duration(int $seconds): string
{
    $seconds = max(0, $seconds);
    $h = intdiv($seconds, 3600);
    $m = intdiv($seconds % 3600, 60);
    if ($h === 0 && $m === 0) {
        return '0m';
    }
    return ($h > 0 ? $h . 'h ' : '') . $m . 'm';
}
