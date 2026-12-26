<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Mailer;
use App\Core\RateLimiter;
use App\Models\User;

/**
 * "Forgot password" for admins using a 6-digit email OTP.
 *
 *   1. Enter email        — looked up in `users`.
 *   2. Enter the OTP      — a 6-digit code mailed to that address.
 *   3. Choose a password  — only reachable once the OTP was verified.
 *
 * The OTP is never stored in plain text: only an HMAC of it lives in the
 * caller's session. Guards against brute-forcing the 1,000,000 possible codes:
 * 5 wrong tries kill the code, codes expire after 10 minutes, and a per-account
 * file counter (shared across sessions) caps requests and wrong guesses.
 */
class PasswordResetController extends Controller
{
    private const OTP_TTL        = 600;  // code valid for 10 minutes
    private const RESET_TTL      = 600;  // after verifying, 10 minutes to set the password
    private const MAX_TRIES      = 5;    // wrong guesses per code
    private const RESEND_AFTER   = 60;   // seconds between "send code" mails
    private const ACCT_MAX_SENDS = 5;    // OTP mails per account per window
    private const ACCT_MAX_FAILS = 10;   // wrong OTP guesses per account per window
    private const ACCT_WINDOW    = 3600;

    // ---- Step 1: email ----

    public function showForgot(): void
    {
        $this->guardAlreadySignedIn();
        $this->view('auth/forgot_password', $this->viewData('Forgot password') + [
            'error' => $_GET['error'] ?? null,
        ], 'auth');
    }

    public function checkEmail(): void
    {
        $this->verifyCsrf();

        $email = strtolower($this->input('email'));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->go('forgot', '?error=empty');
        }

        // Per-IP cap on lookups: stops mass email-guessing and mail-bombing.
        $ip = RateLimiter::ip();
        if (!RateLimiter::take('forgot:' . $ip, 5)) {
            $this->go('forgot', '?error=throttled');
        }

        // Unknown addresses walk through the same screens (account 0, no mail),
        // so this form cannot be used to find out who has an account.
        $account = $this->findAccount($email);
        $this->sendOtp($account['id'] ?? 0, $account['email'] ?? $email, false);
    }

    // ---- Step 2: OTP ----

    public function showVerify(): void
    {
        $reset = $this->pending();
        if ($reset === null) {
            $this->go('forgot', '?error=expired');
        }
        $this->view('auth/verify_otp', $this->viewData('Enter the code') + [
            'email'    => $reset['email'],
            'error'    => $_GET['error'] ?? null,
            'sent'     => isset($_GET['sent']),
            'cooldown' => max(0, self::RESEND_AFTER - (time() - (int) $reset['sent_at'])),
        ], 'auth');
    }

    public function verify(): void
    {
        $this->verifyCsrf();

        $reset = $this->pending();
        if ($reset === null) {
            $this->go('forgot', '?error=expired');
        }

        $code = preg_replace('/\D+/', '', $this->input('otp'));
        if (strlen($code) !== 6) {
            $this->go('verify', '?error=format');
        }
        // Counted before the comparison so parallel guesses cannot outrun the cap.
        if (!RateLimiter::take('otpfail:' . $reset['email'], self::ACCT_MAX_FAILS, self::ACCT_WINDOW)) {
            $this->clear();
            $this->go('forgot', '?error=throttled');
        }

        if (!hash_equals($reset['otp_hash'], $this->hashOtp($code, $reset)) || (int) $reset['account_id'] === 0) {
            $_SESSION['pwreset']['tries'] = (int) $reset['tries'] + 1;
            if ($_SESSION['pwreset']['tries'] >= self::MAX_TRIES) {
                $this->clear();
                $this->go('forgot', '?error=toomany');
            }
            $this->go('verify', '?error=wrong');
        }

        // Correct code: burn it and open the reset step.
        session_regenerate_id(true);
        $_SESSION['pwreset']['otp_hash']    = '';
        $_SESSION['pwreset']['verified']    = true;
        $_SESSION['pwreset']['expires_at']  = time() + self::RESET_TTL;
        $this->go('reset');
    }

    public function resend(): void
    {
        $this->verifyCsrf();

        $reset = $this->pending();
        if ($reset === null) {
            $this->go('forgot', '?error=expired');
        }
        if (time() - (int) $reset['sent_at'] < self::RESEND_AFTER) {
            $this->go('verify', '?error=wait');
        }
        $this->sendOtp($reset['account_id'], $reset['email'], true);
    }

    // ---- Step 3: new password ----

    public function showReset(): void
    {
        $reset = $this->verified();
        if ($reset === null) {
            $this->go('forgot', '?error=expired');
        }
        $this->view('auth/reset_password', $this->viewData('Set a new password') + [
            'email' => $reset['email'],
            'error' => $_GET['error'] ?? null,
        ], 'auth');
    }

    public function reset(): void
    {
        $this->verifyCsrf();

        $reset = $this->verified();
        if ($reset === null) {
            $this->go('forgot', '?error=expired');
        }

        $password = $this->input('password');
        $confirm  = $this->input('password_confirm');
        if (strlen($password) < 8) {
            $this->go('reset', '?error=short');
        }
        if ($password !== $confirm) {
            $this->go('reset', '?error=mismatch');
        }

        $id = (int) $reset['account_id'];
        $model = new User();
        if ($model->findById($id) === null) {
            $this->clear();
            $this->go('forgot', '?error=notfound');
        }
        $model->updatePassword($id, $password);

        $this->clear();
        session_regenerate_id(true);
        RateLimiter::reset('otpsend:' . $reset['email']);
        RateLimiter::reset('otpfail:' . $reset['email']);

        $this->redirect('/login?reset=1');
    }

    // ---- helpers ----

    /** @return array<string,string> step => URL. */
    private function urls(): array
    {
        return [
            'forgot' => url('/forgot-password'),
            'verify' => url('/forgot-password/verify'),
            'resend' => url('/forgot-password/resend'),
            'reset'  => url('/reset-password'),
            'login'  => url('/login'),
        ];
    }

    private function go(string $step, string $suffix = ''): void
    {
        header('Location: ' . $this->urls()[$step] . $suffix);
        exit;
    }

    private function viewData(string $title): array
    {
        return ['title' => $title, 'csrf' => $this->csrfToken(), 'urls' => $this->urls()];
    }

    private function guardAlreadySignedIn(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
    }

    /** @return ?array{id:int,email:string} */
    private function findAccount(string $email): ?array
    {
        $row = (new User())->findByEmail($email);
        if ($row === null || $row['role'] !== 'admin') {
            return null;
        }
        return ['id' => (int) $row['id'], 'email' => (string) $row['email']];
    }

    /** Create a fresh code, mail it, and move to the OTP screen. */
    private function sendOtp(int $accountId, string $email, bool $isResend): void
    {
        if (!RateLimiter::take('otpsend:' . $email, self::ACCT_MAX_SENDS, self::ACCT_WINDOW)) {
            $this->go($isResend ? 'verify' : 'forgot', '?error=throttled');
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $salt = bin2hex(random_bytes(8));
        $data = [
            'account_id' => $accountId,
            'email'      => $email,
            'salt'       => $salt,
            'otp_hash'   => '',
            'tries'      => 0,
            'sent_at'    => time(),
            'expires_at' => time() + self::OTP_TTL,
            'verified'   => false,
        ];
        $data['otp_hash'] = $this->hashOtp($code, $data);

        $body = "Your verification code is: $code\n\nIt is valid for 10 minutes. If you did not request a password reset, you can ignore this email — your password will not change.";
        $sent = $accountId === 0 || Mailer::send($email, 'Your password reset code', 'Password reset code', $body);
        if (!$sent) {
            $this->go($isResend ? 'verify' : 'forgot', '?error=mailfail');
        }

        session_regenerate_id(true);
        $_SESSION['pwreset'] = $data;
        $this->go('verify', '?sent=1');
    }

    private function hashOtp(string $code, array $reset): string
    {
        return hash_hmac('sha256', $code, $reset['salt'] . '|' . $reset['account_id'] . '|' . DB_PASS);
    }

    /** Session state for an unexpired, not-yet-verified OTP. */
    private function pending(): ?array
    {
        $r = $_SESSION['pwreset'] ?? null;
        if (!is_array($r) || !empty($r['verified'])) {
            return null;
        }
        if (($r['expires_at'] ?? 0) < time()) {
            $this->clear();
            return null;
        }
        return $r;
    }

    /** Session state once the OTP has been verified. */
    private function verified(): ?array
    {
        $r = $_SESSION['pwreset'] ?? null;
        if (!is_array($r) || empty($r['verified'])) {
            return null;
        }
        if (($r['expires_at'] ?? 0) < time()) {
            $this->clear();
            return null;
        }
        return $r;
    }

    private function clear(): void
    {
        unset($_SESSION['pwreset']);
    }
}
