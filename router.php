<?php
/**
 * Local dev router for PHP's built-in server — run from the project root:
 *
 *   php -S localhost:8000 router.php
 *
 * Website pages are served as static files; everything under /admin goes to
 * the CRM front controller, mirroring admin/.htaccess. Not used in production.
 */

$uri     = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$docRoot = $_SERVER['DOCUMENT_ROOT'];

// Private folders / files (same rules as admin/.htaccess)
if (preg_match('#^/admin/(app|config|database|storage)(/|$)#', $uri) || preg_match('#/\.env#', $uri)) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

// Uploaded photos are static images only: never execute anything from /uploads.
if (str_starts_with($uri, '/uploads/') && !preg_match('#\.(jpe?g|png|webp)$#i', $uri)) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

if ($uri === '/admin' || str_starts_with($uri, '/admin/')) {
    $file = $docRoot . $uri;
    if ($uri !== '/admin' && $uri !== '/admin/' && is_file($file)) {
        return false; // admin CSS / JS / images
    }
    $_SERVER['SCRIPT_NAME'] = '/admin/index.php';
    require $docRoot . '/admin/index.php';
    return true;
}

return false; // the website itself: static files
