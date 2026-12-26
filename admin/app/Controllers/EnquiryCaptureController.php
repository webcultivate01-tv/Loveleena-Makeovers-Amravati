<?php
namespace App\Controllers;

use App\Core\EnquiryNotifier;
use App\Core\RateLimiter;
use App\Models\Lead;

/**
 * Public endpoint behind the website's contact form (POST /admin/api/enquiry).
 * Saves the message as a new enquiry, which then shows up under Enquiry
 * Management. Runs before any session starts: visitors are not signed in.
 * Replies with JSON: {"ok":true} or {"ok":false,"error":"..."}.
 */
class EnquiryCaptureController
{
    public function submit(): void
    {
        header('Content-Type: application/json; charset=UTF-8');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->reply(405, 'Please submit the form.');
        }

        // Honeypot: real visitors never fill this hidden field in.
        if (($_POST['website'] ?? '') !== '') {
            $this->reply(200); // pretend success, store nothing
        }

        // Per-IP cap so the form cannot be used to flood the inbox.
        $ip = RateLimiter::ip();
        if (!RateLimiter::take('enquiry:' . $ip, 5)) {
            $this->reply(429, 'Too many messages from this device. Please try again later.');
        }

        $clip = static fn(string $key, int $max): string => is_string($_POST[$key] ?? null)
            ? mb_substr(trim($_POST[$key]), 0, $max) : '';

        $name     = $clip('name', 120);
        $email    = mb_strtolower($clip('email', 190));
        $phone    = $clip('phone', 20);
        $company  = $clip('company', 150);
        $solution = $clip('solution', 200);
        $expect   = $clip('contact_method', 20);
        $details  = $clip('message', 5000);

        if ($name === '' || $details === '' || $solution === '') {
            $this->reply(422, 'Please fill in your name, the subject and your message.');
        }
        if (!in_array($solution, Lead::SUBJECTS, true)) {
            $this->reply(422, 'Please choose a subject from the list.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->reply(422, 'Please enter a valid email address.');
        }
        if (!preg_match('/^[0-9+()\-\s]{7,20}$/', $phone)) {
            $this->reply(422, 'Please enter a valid phone number.');
        }

        // Everything the form collects goes into the message so nothing is lost.
        $message = $details;
        if ($company !== '') {
            $message = 'Company: ' . $company . "\n\n" . $message;
        }
        if ($expect !== '') {
            $message .= "\n\nPreferred contact method: " . $expect;
        }

        try {
            $leadId = (new Lead())->create($name, $email, $phone, $solution, $message);
        } catch (\Throwable $e) {
            $this->reply(500, 'We could not save your message right now. Please call or email us.');
        }

        // Answer the visitor first, then send the alert emails (SMTP can be slow).
        http_response_code(200);
        $body = json_encode(['ok' => true]);
        header('Content-Length: ' . strlen($body));
        header('Connection: close');
        echo $body;
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } else {
            @ob_end_flush();
            flush();
        }
        ignore_user_abort(true);
        EnquiryNotifier::notify($leadId, $name, $email, $phone, $solution, $message);
        exit;
    }

    private function reply(int $status, string $error = ''): void
    {
        http_response_code($status);
        echo json_encode($status === 200 ? ['ok' => true] : ['ok' => false, 'error' => $error]);
        exit;
    }
}
