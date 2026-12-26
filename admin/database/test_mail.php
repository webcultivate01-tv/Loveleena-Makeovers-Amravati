<?php
/**
 * Sends one test email with the MAIL_* settings from admin/.env:
 *   php admin/database/test_mail.php someone@example.com
 * Command line only.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/autoload.php';

use App\Core\Mailer;

if (!Mailer::smtpConfigured()) {
    exit("MAIL_USERNAME / MAIL_PASSWORD are empty in admin/.env. Fill them in and run again.\n");
}
$to = $argv[1] ?? MAIL_USERNAME;
if (Mailer::send($to, 'Loveleena CRM test email', 'Email is working', 'New website enquiries will now be emailed automatically.')) {
    echo "Sent to $to. Check the inbox (and Spam).\n";
    exit(0);
}
echo 'Failed: ' . (Mailer::$lastError ?: "'$to' is not a valid email address") . "\n";
exit(1);
