<?php
namespace App\Core;

/**
 * Minimal outbound email (PHP mail()), used for task notifications. Never
 * throws: a mail failure must not break the action that triggered it.
 * On the local dev server (no MTA) messages are appended to
 * storage/mail.log instead, so the flow can still be verified.
 */
final class Mailer
{
    /** Why the last SMTP send failed (empty after a success). */
    public static string $lastError = '';

    public static function send(string $to, string $subject, string $heading, string $bodyText, ?string $linkPath = null, ?string $linkLabel = null): bool
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        // The Host header is attacker-controlled (the public contact form sends
        // these mails), so a live server only links to the configured APP_URL.
        $base = APP_URL !== '' ? APP_URL : (IS_LOCAL_ENV ? 'http://' . $_SERVER['HTTP_HOST'] : '');
        $link = ($linkPath && $base !== '') ? $base . $linkPath : null;

        $html = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;padding:20px;color:#1f2937">'
            . '<h2 style="margin:0 0 12px;font-size:18px">' . htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') . '</h2>'
            . '<div style="font-size:14px;line-height:1.6;white-space:pre-wrap">' . htmlspecialchars($bodyText, ENT_QUOTES, 'UTF-8') . '</div>'
            . ($link ? '<p style="margin:20px 0"><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '" style="background:#4f46e5;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none;font-size:14px">'
                . htmlspecialchars($linkLabel ?: 'Open', ENT_QUOTES, 'UTF-8') . '</a></p>' : '')
            . '<p style="font-size:12px;color:#6b7280;margin-top:24px">' . htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') . '</p></div>';

        // Strip CR/LF so a crafted subject/name can never inject extra headers.
        $subject = trim(preg_replace('/[\r\n]+/', ' ', $subject));

        return self::deliver($to, $subject, $html, $bodyText . ($link ? "\nLINK: $link" : ''), defined('MAIL_FROM_NAME') ? (string) MAIL_FROM_NAME : APP_NAME);
    }

    /** Thank-you email to the website visitor: company logo and name only. */
    public static function thankYou(string $to, string $name, string $solution, string $phone): bool
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $company = 'Loveleena Beauty Parlour';
        $subject = 'Thank you for your enquiry - ' . $company;
        $about   = ($solution === '' || strcasecmp($solution, 'Other') === 0) ? '' : ' about ' . $solution;
        $text    = "Dear $name,\n\nThank you for contacting $company.\n\n"
                 . "We have received your enquiry$about. Our team will get back to you within 24 hours.\n\n"
                 . "For anything urgent, please call us on $phone.\n\n"
                 . "Warm regards,\nTeam $company\nAmravati";

        // The logo travels inside the email, so it shows even from a local server.
        $logo = __DIR__ . '/../../assets/img/logo.png';
        $logo = is_file($logo) ? $logo : null;
        $head = $logo
            ? '<img src="cid:logo" alt="' . $company . '" width="180" style="display:inline-block;width:180px;height:auto;border:0">'
            : '<div style="font-size:26px;font-weight:bold">' . $company . '</div>';

        $html = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;padding:24px;color:#1f2937">'
            . '<div style="text-align:center;padding-bottom:20px;border-bottom:2px solid #c8955a">' . $head . '</div>'
            . '<div style="font-size:15px;line-height:1.6;padding-top:20px">'
            . nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'), false)
            . '</div></div>';

        return self::deliver($to, $subject, $html, $text, $company, $logo);
    }

    /** Send over SMTP, or (local without SMTP) write to mail.log, or use mail(). */
    private static function deliver(string $to, string $subject, string $html, string $logText, string $fromName, ?string $logo = null): bool
    {
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        [$mimeHeaders, $mimeBody] = self::mime($html, $logo);

        self::$lastError = '';
        if (self::smtpConfigured()) {
            $sent = self::smtpSend($to, $encodedSubject, $mimeHeaders, $mimeBody, $fromName);
            if (!$sent) {
                // Never silent: record who was missed and why (no message body).
                $line = '[' . date('Y-m-d H:i:s') . "] FAILED TO: $to | SUBJECT: $subject | " . self::$lastError;
                error_log($line);
                @file_put_contents(__DIR__ . '/../../storage/mail.log', $line . "\n---\n", FILE_APPEND);
            }
            return $sent;
        }

        if (IS_LOCAL_ENV) {
            $log = __DIR__ . '/../../storage/mail.log';
            @file_put_contents($log, '[' . date('Y-m-d H:i:s') . "] TO: $to | SUBJECT: $subject\n$logText\n---\n", FILE_APPEND);
            return true;
        }

        $host     = preg_replace('/^www\./', '', (string) parse_url(APP_URL, PHP_URL_HOST));
        $from     = 'noreply@' . ($host !== '' ? $host : 'localhost.local');
        $headers  = "MIME-Version: 1.0\r\nFrom: $fromName <$from>\r\n" . $mimeHeaders;

        try {
            return (bool) @mail($to, $encodedSubject, $mimeBody, $headers);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** @return array{0:string,1:string} content headers and body; the logo is an inline image. */
    private static function mime(string $html, ?string $logo): array
    {
        $htmlHeaders = "Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n";
        $htmlBody    = chunk_split(base64_encode($html));
        if ($logo === null) {
            return [$htmlHeaders, $htmlBody];
        }
        $b    = 'loveena-' . bin2hex(random_bytes(12));
        $body = "--$b\r\n$htmlHeaders\r\n$htmlBody"
              . "--$b\r\nContent-Type: image/png\r\nContent-Transfer-Encoding: base64\r\n"
              . "Content-ID: <logo>\r\nContent-Disposition: inline; filename=\"logo.png\"\r\n\r\n"
              . chunk_split(base64_encode((string) file_get_contents($logo)))
              . "--$b--\r\n";
        return ["Content-Type: multipart/related; boundary=\"$b\"\r\n", $body];
    }

    /** True once MAIL_USERNAME / MAIL_PASSWORD are filled in .env. */
    public static function smtpConfigured(): bool
    {
        return defined('MAIL_USERNAME') && defined('MAIL_PASSWORD')
            && MAIL_USERNAME !== '' && MAIL_PASSWORD !== ''
            && !str_starts_with((string) MAIL_USERNAME, 'REPLACE');
    }

    /**
     * Send one HTML message over SMTP with implicit TLS (Gmail: smtp.gmail.com:465).
     * Plain sockets, no library. Never throws.
     */
    private static function smtpSend(string $to, string $encodedSubject, string $mimeHeaders, string $mimeBody, string $fromName): bool
    {
        $host     = defined('MAIL_HOST') ? (string) MAIL_HOST : 'smtp.gmail.com';
        $port     = defined('MAIL_PORT') ? (int) MAIL_PORT : 465;
        $user     = (string) MAIL_USERNAME;
        $pass     = str_replace(' ', '', (string) MAIL_PASSWORD); // Google shows app passwords in groups of 4
        $fromName = trim(preg_replace('/[\r\n"]+/', ' ', $fromName));

        $fp = @stream_socket_client('ssl://' . $host . ':' . $port, $errno, $errstr, 12);
        if (!$fp) {
            self::$lastError = "Cannot connect to $host:$port ($errstr)";
            return false;
        }
        stream_set_timeout($fp, 12);

        $read = static function () use ($fp): string {
            $out = '';
            while (($line = fgets($fp, 515)) !== false) {
                $out .= $line;
                if (strlen($line) < 4 || $line[3] === ' ') {
                    break;
                }
            }
            return $out;
        };
        // Reads one reply; keeps the server's own words when it is not the expected one.
        $expect = static function (string $code) use ($read): bool {
            $reply = $read();
            if (str_starts_with($reply, $code)) {
                return true;
            }
            self::$lastError = 'SMTP: ' . (trim($reply) !== '' ? trim(preg_replace('/\s+/', ' ', $reply)) : 'no reply from server');
            return false;
        };
        $cmd = static function (string $c, string $code) use ($fp, $expect): bool {
            fwrite($fp, $c . "\r\n");
            return $expect($code);
        };

        try {
            if (!$expect('220')) { return false; }
            if (!$cmd('EHLO ' . (gethostname() ?: 'localhost'), '250')) { return false; }
            if (!$cmd('AUTH LOGIN', '334')) { return false; }
            if (!$cmd(base64_encode($user), '334')) { return false; }
            if (!$cmd(base64_encode($pass), '235')) { return false; }
            if (!$cmd('MAIL FROM:<' . $user . '>', '250')) { return false; }
            if (!$cmd('RCPT TO:<' . $to . '>', '250')) { return false; }
            if (!$cmd('DATA', '354')) { return false; }

            $msg = 'Date: ' . date('r') . "\r\n"
                 . 'From: =?UTF-8?B?' . base64_encode($fromName) . "?= <$user>\r\n"
                 . "To: <$to>\r\n"
                 . "Subject: $encodedSubject\r\n"
                 . "MIME-Version: 1.0\r\n"
                 . $mimeHeaders . "\r\n" . $mimeBody;
            // No dot-stuffing needed: no line starts with "." (base64, headers, "--" boundaries).
            fwrite($fp, $msg . "\r\n.\r\n");
            $ok = $expect('250');
            @fwrite($fp, "QUIT\r\n");
            return $ok;
        } catch (\Throwable $e) {
            self::$lastError = $e->getMessage();
            return false;
        } finally {
            @fclose($fp);
        }
    }
}
