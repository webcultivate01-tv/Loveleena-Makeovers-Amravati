<?php
namespace App\Core;

use App\Models\Setting;

/** Sends the "new enquiry" emails chosen under Settings. Never throws. */
final class EnquiryNotifier
{
    public static function notify(int $leadId, string $name, string $email, string $phone, string $solution, string $message): void
    {
        try {
            $settings = new Setting();
            $body = "Name: $name\nEmail: $email\nPhone: $phone\nSolution: $solution\n\n$message";
            $link = BASE_PATH . '/enquiries/view?id=' . $leadId;
            foreach ($settings->enquiryRecipients() as $to) {
                Mailer::send($to, 'New enquiry from ' . $name, 'New website enquiry', $body, $link, 'Open enquiry');
            }
            // The visitor's address is unverified: one thank-you per address per day,
            // a daily ceiling, and no links smuggled in through the name.
            if ($email !== '' && $settings->flag('notify_visitor_ack')
                && RateLimiter::take('ack:' . $email, 1, 86400)
                && RateLimiter::take('ack:all', 100, 86400)) {
                $safeName = preg_match('/^[\p{L}\p{M}][\p{L}\p{M} .\'-]{0,59}$/u', $name)
                    && !preg_match('/\p{L}\.\p{L}{2}/u', $name) ? $name : 'Customer';
                Mailer::thankYou($email, $safeName, $solution, $settings->get('contact_phone') ?: '+91 90112 80661');
            }
        } catch (\Throwable $e) {
            error_log('Enquiry notification failed: ' . $e->getMessage());
        }
    }
}
