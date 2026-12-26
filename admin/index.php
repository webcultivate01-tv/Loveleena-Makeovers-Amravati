<?php
/**
 * Front controller for the Loveleena CRM — served at /admin on the website.
 * Every request under /admin (thanks to .htaccess) is routed through here:
 * the admin panel and the public
 * enquiry endpoint used by the website's contact form.
 */

declare(strict_types=1);

// 1. Load configuration (DB credentials, paths, session settings)
require __DIR__ . '/config/config.php';

// 2. Simple PSR-4-ish autoloader: App\Core\Router -> app/Core/Router.php
require __DIR__ . '/config/autoload.php';

// Unexpected errors (bad input types, database trouble) get a plain 500.
if (!DEBUG) {
    set_exception_handler(static function (\Throwable $e): void {
        error_log((string) $e);
        http_response_code(500);
        echo 'Something went wrong. Please try again.';
    });
}

// 2b. Security headers on every response.
header_remove('X-Powered-By');
header('X-Frame-Options: DENY');                       // no clickjacking
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
header("Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'");
header('Cross-Origin-Opener-Policy: same-origin');
if (SECURE_COOKIES) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}
// The panel is private: keep it out of search engines and browser/proxy caches.
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, max-age=0');

// 2c. Public enquiry endpoint (the website's contact form posts here). Handled
// before any session: visitors are not signed in.
$publicPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (BASE_PATH !== '' && str_starts_with($publicPath, BASE_PATH)) {
    $publicPath = substr($publicPath, strlen(BASE_PATH));
}
$publicPath = '/' . trim($publicPath, '/');
if ($publicPath === '/api/enquiry') {
    (new \App\Controllers\EnquiryCaptureController())->submit();
    exit;
}

// Public, non-secret site settings (social links, contact details) for the website.
if ($publicPath === '/api/settings') {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: public, max-age=60');
    header('Access-Control-Allow-Origin: *');
    try {
        echo json_encode((new \App\Models\Setting())->publicData());
    } catch (\Throwable $e) {
        echo '{}';
    }
    exit;
}

// Public gallery photos + categories (read by the website's Gallery page).
if ($publicPath === '/api/media') {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: public, max-age=30');
    header('Access-Control-Allow-Origin: *');
    try {
        echo json_encode((new \App\Models\Media())->publicData());
    } catch (\Throwable $e) {
        echo '{}';
    }
    exit;
}

// 3. Secure session start
// Stay signed in for SESSION_LIFETIME (7 days) until the user logs out.
// Session files go in our own folder: on shared hosting the default temp dir
// is cleaned by other sites' PHP garbage collection, which would end the
// session early no matter how long the cookie lives.
$sessionDir = __DIR__ . '/storage/sessions';
if (!is_dir($sessionDir)) {
    @mkdir($sessionDir, 0700, true);
    @file_put_contents($sessionDir . '/.htaccess', "Require all denied\n");
}
if (is_dir($sessionDir) && is_writable($sessionDir)) {
    session_save_path($sessionDir);
}
ini_set('session.gc_maxlifetime', (string) SESSION_LIFETIME);
ini_set('session.use_strict_mode', '1');   // reject session IDs the server never issued
ini_set('session.use_only_cookies', '1');  // never accept a session ID from the URL
ini_set('session.use_trans_sid', '0');
if (PHP_VERSION_ID < 80400) {
    // PHP 8.4 fixed the session ID format and deprecated this directive.
    ini_set('session.sid_length', '48');
}

$readOnlyReq = false;

session_name(SESSION_NAME);
session_start([
    'cookie_lifetime' => SESSION_LIFETIME,
    'cookie_path'     => '/',
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure'   => SECURE_COOKIES, // set true once you have HTTPS
    'read_and_close'  => $readOnlyReq,
]);

// Any write (form submit) invalidates the short-lived per-session cache of
// sidebar counters, so the user always sees the result of their own action.
if (!$readOnlyReq && ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    unset($_SESSION['_pc']);
}

// Sliding expiry: every visit pushes the cookie another 7 days out, so you
// are only signed out after 7 days of not opening the site (or on logout).
if (!headers_sent() && session_id() !== '') {
    setcookie(session_name(), session_id(), [
        'expires'  => time() + SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => SECURE_COOKIES,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// 4. Boot the router and register routes
use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\PasswordResetController;
use App\Controllers\DashboardController;
use App\Controllers\AccountController;
use App\Controllers\EnquiryController;
use App\Controllers\ReportController;
use App\Controllers\SettingsController;
use App\Controllers\MediaController;
use App\Controllers\CategoryController;

$router = new Router();

// ---- Public: sign-in ----
$router->get('/login',        [AuthController::class, 'showLogin']);
$router->post('/login',       [AuthController::class, 'login']);
$router->post('/logout',      [AuthController::class, 'logout']);

// Forgot password — 4-digit email OTP (public).
$router->get('/forgot-password',          [PasswordResetController::class, 'showForgot']);
$router->post('/forgot-password',         [PasswordResetController::class, 'checkEmail']);
$router->get('/forgot-password/verify',   [PasswordResetController::class, 'showVerify']);
$router->post('/forgot-password/verify',  [PasswordResetController::class, 'verify']);
$router->post('/forgot-password/resend',  [PasswordResetController::class, 'resend']);
$router->get('/reset-password',           [PasswordResetController::class, 'showReset']);
$router->post('/reset-password',          [PasswordResetController::class, 'reset']);

// ---- Admin panel (Auth is checked inside each controller) ----
$router->get('/', [DashboardController::class, 'index']);

// Enquiry Management 
$router->get('/enquiries',            [EnquiryController::class, 'index']);
$router->get('/enquiries/view',       [EnquiryController::class, 'show']);
$router->get('/enquiries/export',     [EnquiryController::class, 'exportPdf']);
$router->post('/enquiries/important', [EnquiryController::class, 'toggleImportant']);
$router->post('/enquiries/client',    [EnquiryController::class, 'toggleClient']);
$router->post('/enquiries/status',    [EnquiryController::class, 'updateStatus']);
$router->post('/enquiries/notes',     [EnquiryController::class, 'addNote']);
$router->post('/enquiries/delete',    [EnquiryController::class, 'destroy']);

// Reports
$router->get('/reports',          [ReportController::class, 'index']);
$router->get('/reports/generate', [ReportController::class, 'generate']);
$router->get('/reports/export',   [ReportController::class, 'exportExcel']);

// My account (change own password / profile)
$router->get('/account',            [AccountController::class, 'index']);
$router->post('/account/password',  [AccountController::class, 'updatePassword']);
$router->post('/account/profile',   [AccountController::class, 'updateProfile']);

// Settings: enquiry alerts, social links, contact details
$router->get('/settings',  [SettingsController::class, 'index']);
$router->post('/settings', [SettingsController::class, 'save']);

// Media management: gallery photos + categories
$router->get('/media',                  [MediaController::class, 'index']);
$router->post('/media/upload',          [MediaController::class, 'upload']);
$router->post('/media/upload-done',     [MediaController::class, 'uploadDone']);
$router->post('/media/caption',         [MediaController::class, 'caption']);
$router->post('/media/delete',          [MediaController::class, 'delete']);

// Category management: the groups the gallery photos are sorted into
$router->get('/categories',          [CategoryController::class, 'index']);
$router->post('/categories/add',     [CategoryController::class, 'add']);
$router->post('/categories/rename',  [CategoryController::class, 'rename']);
$router->post('/categories/delete',  [CategoryController::class, 'delete']);

// ---- Login wall ----
// Every route needs a signed-in admin unless it is listed here, so a new page
// is protected even if its controller forgets to check.
$publicRoutes = [
    '/login', '/logout',
    '/forgot-password', '/forgot-password/verify', '/forgot-password/resend', '/reset-password',
];
if (!in_array($publicPath, $publicRoutes, true) && !\App\Core\Auth::check()) {
    header('Location: ' . url('/login'));
    exit;
}

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
