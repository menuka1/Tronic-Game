<?php
namespace App\Core;

/** Fixed-window counter in MySQL, safe under concurrency. */
final class RateLimiter
{
    public static function tooMany(string $key, int $max): bool
    {
        $row = Database::one('SELECT hits FROM rate_limits WHERE rkey = ? AND reset_at > NOW()', [hash('sha256', $key)]);
        return $row !== null && (int) $row['hits'] >= $max;
    }

    public static function hit(string $key, int $seconds): int
    {
        $k = hash('sha256', $key);
        $reset = date('Y-m-d H:i:s', time() + $seconds);
        // Occasional clean-up so expired windows do not accumulate (no cron needed).
        if (random_int(1, 200) === 1) {
            Database::q('DELETE FROM rate_limits WHERE reset_at < NOW()');
        }
        Database::q(
            'INSERT INTO rate_limits (rkey, hits, reset_at) VALUES (?, 1, ?)
             ON DUPLICATE KEY UPDATE hits = IF(reset_at > NOW(), hits + 1, 1), reset_at = IF(reset_at > NOW(), reset_at, ?)',
            [$k, $reset, $reset]
        );
        return (int) Database::value('SELECT hits FROM rate_limits WHERE rkey = ?', [$k]);
    }

    public static function clear(string $key): void
    {
        Database::q('DELETE FROM rate_limits WHERE rkey = ?', [hash('sha256', $key)]);
    }

    /** Count one request and fail with 429 once the window is exhausted. */
    public static function enforce(string $key, int $max, int $seconds): void
    {
        if (self::hit($key, $seconds) > $max) {
            throw new HttpException(429, 'Too many requests. Please wait a few minutes and try again.');
        }
    }
}
