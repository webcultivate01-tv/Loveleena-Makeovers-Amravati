<?php
namespace App\Core;

use App\Models\User;

/**
 * Session-based authentication helper.
 */
class Auth
{
    /** Attempt login with email + password. Returns true on success. */
    public static function attempt(string $email, string $password): bool
    {
        $user = (new User())->findByEmail($email);
        if ($user === null || $user['role'] !== 'admin') {
            // Burn the same time as a real check so response time doesn't reveal which emails exist.
            password_hash($password, PASSWORD_DEFAULT);
            return false;
        }
        if (!password_verify($password, $user['password_hash'])) {
            return false;
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            (new User())->updatePassword((int) $user['id'], $password);
        }

        // Re-read: the rehash above may have changed the stored hash.
        $user = (new User())->findAuthById((int) $user['id']);

        // Prevent session fixation: new ID on privilege change.
        session_regenerate_id(true);
        $_SESSION['user_id']   = (int) $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['_ua']       = self::fingerprint();
        self::rememberPassword($user['password_hash']);
        return true;
    }

    /** Tie this session to the current password, so changing it signs out every other one. */
    public static function rememberPassword(string $passwordHash): void
    {
        $_SESSION['_pw'] = hash('sha256', $passwordHash);
    }

    /** Hash of the browser's User-Agent; a stolen session cookie replayed from another browser fails it. */
    public static function fingerprint(): string
    {
        return hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    }

    /**
     * Logged in AND still valid. The account is re-read on every request so a
     * deleted user, or a changed password, ends access immediately
     * instead of leaving a 7-day session. A session replayed from a different
     * browser (User-Agent mismatch) is rejected and destroyed.
     */
    public static function check(): bool
    {
        if (empty($_SESSION['user_id'])) {
            return false;
        }
        if (!hash_equals((string) ($_SESSION['_ua'] ?? ''), self::fingerprint())) {
            self::logout();
            return false;
        }
        $me = (new User())->findAuthById((int) $_SESSION['user_id']);
        if ($me === null || $me['role'] !== 'admin'
            || !hash_equals((string) ($_SESSION['_pw'] ?? ''), hash('sha256', $me['password_hash']))) {
            self::logout();
            return false;
        }
        $_SESSION['user_name'] = $me['name'];
        return true;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    public static function name(): string
    {
        return $_SESSION['user_name'] ?? 'Admin';
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
