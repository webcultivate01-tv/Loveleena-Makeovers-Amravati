<?php
/**
 * Create (or reset) an admin account from the command line:
 *
 *   php database/create_admin.php "Full Name" you@example.com "StrongPassword"
 *
 * Needs the tables from database/setup.sql and the credentials in .env.
 * Not reachable from the web (database/ is blocked in .htaccess).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this from the command line.');
}
if ($argc < 4) {
    exit("Usage: php database/create_admin.php \"Full Name\" email password\n");
}

define('BASE_PATH', '');
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/autoload.php';

[, $name, $email, $password] = $argv;
$email = strtolower(trim($email));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
    exit("Enter a valid email and a password of at least 8 characters.\n");
}

$users = new App\Models\User();
$existing = $users->findByEmail($email);
if ($existing !== null) {
    $users->updatePassword((int) $existing['id'], $password);
    exit("Password updated for existing account $email.\n");
}
$users->create(trim($name), $email, $password);
echo "Admin account created for $email.\n";
