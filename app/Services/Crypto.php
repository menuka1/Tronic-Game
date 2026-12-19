<?php
namespace App\Services;

/**
 * Encryption for personal data. DATA_KEY (64 hex characters in .env) is the key that
 * decrypts it; bin/decrypt.php uses the same format. Losing the key loses the data.
 */
final class Crypto
{
    public static function key(): string
    {
        $hex = (string) config('app.data_key');
        if (strlen($hex) !== 64 || !ctype_xdigit($hex)) {
            throw new \RuntimeException('DATA_KEY must be 64 hex characters.');
        }
        return hex2bin($hex);
    }

    public static function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        return 'v1:' . base64_encode($iv . $tag . $cipher);
    }

    public static function decrypt(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $blob = base64_decode(substr($value, 3), true);
        $plain = openssl_decrypt(substr($blob, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($blob, 0, 12), substr($blob, 12, 16));
        return $plain === false ? '[cannot decrypt: wrong DATA_KEY]' : $plain;
    }

    /** Stable keyed hash, so duplicates can be found without decrypting. */
    public static function index(string $value): string
    {
        return hash_hmac('sha256', $value, hash_hmac('sha256', 'blind-index', self::key(), true));
    }
}
