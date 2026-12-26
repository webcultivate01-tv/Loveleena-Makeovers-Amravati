<?php
namespace App\Core;

/**
 * File-based failed-attempt limiter (no extra DB table needed).
 *
 * Used on the login forms: after too many wrong passwords an account (and the
 * IP address making the guesses) is locked out for a while, so passwords can't
 * be brute-forced. Counters live in admin/storage/throttle/ (web-denied).
 */
final class RateLimiter
{
    /** Failures allowed before a lockout kicks in. */
    public const MAX_PER_ACCOUNT = 5;
    public const MAX_PER_IP      = 15;
    /** Window / lockout length in seconds. */
    public const WINDOW          = 900; // 15 minutes

    /** The visitor's IP. REMOTE_ADDR only — forwarded headers are client-controlled. */
    public static function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    }

    /**
     * Count one attempt against $key and say whether it is still within $max per
     * $window seconds. Check and increment happen under one file lock, so
     * parallel requests cannot all slip through before the counter moves.
     */
    public static function take(string $key, int $max, int $window = self::WINDOW): bool
    {
        return self::update($key, static function (array $c) use ($max, $window): array {
            if ($c['n'] >= $max) {
                return [$c, false];
            }
            // The window starts with the first attempt and is not extended.
            return [['n' => $c['n'] + 1, 'until' => $c['until'] ?: time() + $window], true];
        });
    }

    /** Reserve one sign-in attempt against both the account and the IP. */
    public static function attempt(string $scope, string $email): bool
    {
        return self::take('ip:' . $scope . ':' . self::ip(), self::MAX_PER_IP)
            && self::take(self::accountKey($scope, $email), self::MAX_PER_ACCOUNT);
    }

    /** Successful sign-in: forgive the account, and don't count it against the IP. */
    public static function succeeded(string $scope, string $email): void
    {
        self::reset(self::accountKey($scope, $email));
        self::update('ip:' . $scope . ':' . self::ip(), static function (array $c): array {
            $c['n'] = max(0, $c['n'] - 1);
            return [$c, true];
        });
    }

    public static function reset(string $key): void
    {
        @unlink(self::file($key));
    }

    // ---- internals ----

    private static function accountKey(string $scope, string $email): string
    {
        return 'acct:' . $scope . ':' . strtolower(trim($email));
    }

    private static function file(string $key): string
    {
        $dir = __DIR__ . '/../../storage/throttle';
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
            @file_put_contents($dir . '/.htaccess', "Require all denied\n");
        }
        return $dir . '/' . hash('sha256', $key) . '.json';
    }

    /**
     * Read-modify-write one counter under an exclusive lock. Fails closed: if
     * the counter cannot be opened, the attempt is refused.
     *
     * @param callable(array{n:int,until:int}):array{0:array,1:bool} $change
     */
    private static function update(string $key, callable $change): bool
    {
        $fp = @fopen(self::file($key), 'c+');
        if ($fp === false || !flock($fp, LOCK_EX)) {
            error_log('RateLimiter: storage/throttle is not writable');
            return false;
        }
        $c = json_decode((string) stream_get_contents($fp), true);
        if (!is_array($c) || (int) ($c['until'] ?? 0) < time()) {
            $c = ['n' => 0, 'until' => 0];
        }
        [$new, $result] = $change(['n' => (int) $c['n'], 'until' => (int) $c['until']]);
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($new));
        flock($fp, LOCK_UN);
        fclose($fp);
        return $result;
    }
}
