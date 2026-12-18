<?php

/**
 * رمزنگاری (Encryption System)
 * -------------------------------
 * دو مفهوم متمایز را با هم ببین:
 *
 *   ۱) Hash (یک‌طرفه): رمز عبور. از خروجی نمی‌توان به ورودی برگشت.
 *      password_hash() با الگوریتم bcrypt — استاندارد فعلی PHP.
 *
 *   ۲) Encryption (دوطرفه): داده‌هایی که بعداً باید بخوانی
 *      (شماره کارت، توکن‌ها) با sodium/openssl.
 *
 * نکته‌ی امنیتی:
 *   - هرگز md5/sha1 برای رمز عبور استفاده نکن (خیلی سریع‌اند → brute-force آسان)
 *   - کلید رمزنگاری را در .env نگه دار و هرگز commit نکن
 */

declare(strict_types=1);

namespace App\Utils;

use RuntimeException;

final class Crypto
{
    public function __construct(
        private readonly string $key,
    ) {
    }

    // ---------------- Hash رمز عبور ----------------

    /** درست کردن hash رمز عبور (bcrypt خودکار salt می‌سازد) */
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }

    /** بررسی رمز عبور در برابر hash (در مقایسه‌های حساس از timing-safe) */
    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /** آیا hash باید دوباره ساخته شود (مثلاً الگوریتم قدیمی شده) */
    public static function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_BCRYPT);
    }

    // ---------------- رمزنگاری دوطرفه (Sodium) ----------------

    /**
     * رمزنگاری پیام با XChaCha20-Poly1305 (مدرن و سریع).
     * خروجی base64 برای ذخیره‌ی راحت در دیتابیس.
     */
    public function encryptString(string $plaintext): string
    {
        $this->assertKeyLength();

        $nonce = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $ciphertext = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt(
            $plaintext,
            '',
            $nonce,
            $this->keyBytes()
        );

        return base64_encode($nonce . $ciphertext);
    }

    /** رمزگشایی — در صورت دستکاری داده، Exception می‌دهد (integrity built-in) */
    public function decryptString(string $payload): string
    {
        $this->assertKeyLength();

        $decoded = base64_decode($payload, true);
        if ($decoded === false) {
            throw new RuntimeException('Encrypted payload is not valid base64.');
        }

        $nonceSize = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
        if (strlen($decoded) < $nonceSize) {
            throw new RuntimeException('Encrypted payload is too short.');
        }

        $nonce = substr($decoded, 0, $nonceSize);
        $ciphertext = substr($decoded, $nonceSize);

        $plaintext = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(
            $ciphertext,
            '',
            $nonce,
            $this->keyBytes()
        );

        if ($plaintext === false) {
            throw new RuntimeException('Decryption failed — wrong key or tampered data.');
        }

        return $plaintext;
    }

    /** تولید کلید جدید (برای .env: APP_KEY) */
    public static function generateKey(): string
    {
        return 'base64:' . base64_encode(sodium_crypto_aead_xchacha20poly1305_ietf_keygen());
    }

    // ---------------- توکن‌های امضا شده (HMAC) ----------------

    /**
     * امضای HMAC داده (مثل توکن‌های «بازیابی رمز»)
     * همان مکانیزمی که signed-URLهای لاراول استفاده می‌کنند.
     */
    public function sign(array $data): string
    {
        $payload = base64_encode((string) json_encode($data, JSON_UNESCAPED_UNICODE));
        $signature = hash_hmac('sha256', $payload, $this->keyBytes(), true);
        return $payload . '.' . base64_encode($signature);
    }

    /** بررسی و بازکردن داده‌ی امضاشده — اگر دستکاری شده باشد null */
    public function unsign(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return null;
        }

        [$payload, $signature] = $parts;
        $expected = base64_encode(hash_hmac('sha256', $payload, $this->keyBytes(), true));

        if (!hash_equals($expected, $signature)) {
            return null;
        }

        $decoded = json_decode((string) base64_decode($payload, true), true);
        return is_array($decoded) ? $decoded : null;
    }

    // ---------------- داخلی ----------------

    private function keyBytes(): string
    {
        // اجازه‌ی فرمت base64:key (همانند لاراول) و رشته‌ی خام
        if (str_starts_with($this->key, 'base64:')) {
            return (string) base64_decode(substr($this->key, 7), true);
        }
        return $this->key;
    }

    private function assertKeyLength(): void
    {
        $length = strlen($this->keyBytes());
        $required = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES;
        if ($length !== $required) {
            throw new RuntimeException(
                "Encryption key must be {$required} bytes (got {$length}). Use Crypto::generateKey()."
            );
        }
    }
}
