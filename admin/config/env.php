<?php
/**
 * Loads admin/.env (all credentials live there, gitignored and blocked from
 * the web) and defines DB_* / MAIL_* constants. Safe to require more than once.
 */

declare(strict_types=1);

if (!function_exists('env')) {
    /** Read a value from .env (or the real environment). */
    function env(string $key, ?string $default = null): ?string
    {
        static $vars = null;
        if ($vars === null) {
            $vars = [];
            $file = dirname(__DIR__) . '/.env';
            if (is_file($file)) {
                foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                    $line = trim($line);
                    if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                        continue;
                    }
                    [$k, $v] = explode('=', $line, 2);
                    $k = trim($k);
                    $v = trim($v);
                    if ($v !== '' && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0]) {
                        $v = substr($v, 1, -1);
                    }
                    $vars[$k] = $v;
                }
            }
        }
        if (isset($vars[$key])) {
            return $vars[$key];
        }
        $real = getenv($key);
        return $real !== false ? $real : $default;
    }
}

if (!defined('DB_HOST')) {
    define('DB_HOST',    env('DB_HOST', 'localhost'));
    define('DB_PORT',    env('DB_PORT', '3306'));
    define('DB_NAME',    env('DB_NAME', ''));
    define('DB_USER',    env('DB_USER', ''));
    define('DB_PASS',    env('DB_PASS', ''));
    define('DB_CHARSET', env('DB_CHARSET', 'utf8mb4'));

    define('MAIL_HOST',      env('MAIL_HOST', 'smtp.gmail.com'));
    define('MAIL_PORT',      (int) env('MAIL_PORT', '465'));
    define('MAIL_USERNAME',  env('MAIL_USERNAME', ''));
    define('MAIL_PASSWORD',  env('MAIL_PASSWORD', ''));
    define('MAIL_FROM_NAME', env('MAIL_FROM_NAME', 'Loveleena CRM'));

    // Public address of the site, e.g. https://example.com — used for links in
    // emails. Never built from the request on a live server.
    define('APP_URL', rtrim((string) env('APP_URL', ''), '/'));
}
