<?php

// JWT (JSON Web Token) — educational HS256 implementation with hash_hmac, no libraries.
// JWT (توکن وب JSON) — پیاده‌سازی آموزشی HS256 با hash_hmac، بدون کتابخانه.

declare(strict_types=1);

namespace Api\Http;

use InvalidArgumentException;
use RuntimeException;

final class Jwt
{
    private const ALGORITHM = 'HS256';

    // Build a signed token: header.payload.signature (all base64url).
    // ساخت توکن امضاشده: header.payload.signature (همگی base64url).
    // Claims given by the caller (sub, email, ...) plus iat/exp added here.
    // ادعاهای کاربر (sub و email و ...) به‌همراه iat و exp که همین‌جا اضافه می‌شوند.
    public static function encode(array $claims, string $secret, int $ttl): string
    {
        $issuedAt = time();
        $payload = $claims + ['iat' => $issuedAt, 'exp' => $issuedAt + $ttl];

        $header = self::base64urlEncode(self::toJson(['alg' => self::ALGORITHM, 'typ' => 'JWT']));
        $body = self::base64urlEncode(self::toJson($payload));

        // HMAC-SHA256 over "header.payload" — this is the signature
        // امضای HMAC-SHA256 روی «header.payload» — همین امضاست
        $signature = self::base64urlEncode(
            hash_hmac('sha256', $header . '.' . $body, $secret, true)
        );

        return $header . '.' . $body . '.' . $signature;
    }

    // Verify the signature and expiry, then return the payload claims.
    // بررسی امضا و انقضا و سپس بازگرداندن ادعاهای توکن.
    // Throws: InvalidArgumentException = malformed/bad signature, RuntimeException = expired.
    // پرتاب خطا: InvalidArgumentException یعنی توکن خراب/امضای نامعتبر، RuntimeException یعنی منقضی.
    public static function decode(string $token, string $secret): object
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new InvalidArgumentException('Invalid token: expected header.payload.signature.');
        }

        [$header64, $body64, $signature64] = $parts;

        // Recompute the signature and compare in constant time (timing-safe)
        // امضا را دوباره محاسبه و به‌صورت زمان-ثابت مقایسه می‌کنیم
        $expected = self::base64urlEncode(hash_hmac('sha256', $header64 . '.' . $body64, $secret, true));
        if (!hash_equals($expected, $signature64)) {
            throw new InvalidArgumentException('Invalid token: signature mismatch.');
        }

        $header = json_decode(self::base64urlDecode($header64));
        if (!is_object($header) || ($header->alg ?? '') !== self::ALGORITHM) {
            throw new InvalidArgumentException('Invalid token: unsupported algorithm.');
        }

        $payload = json_decode(self::base64urlDecode($body64));
        if (!is_object($payload)) {
            throw new InvalidArgumentException('Invalid token: unreadable payload.');
        }

        // Expiry check: exp is a Unix timestamp
        // بررسی انقضا: exp یک زمان یونیکس است
        if (isset($payload->exp) && time() >= (int) $payload->exp) {
            throw new RuntimeException('Token expired.');
        }

        return $payload;
    }

    // URL-safe Base64: "+" -> "-", "/" -> "_", no "=" padding
    // Base64 امن برای URL: «+» به «-» و «/» به «_» تبدیل و «=» حذف می‌شود
    public static function base64urlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    // Reverse of base64urlEncode: restore padding, then decode
    // وارونهٔ base64urlEncode: پر کردن «=» و سپس رمزگشایی
    public static function base64urlDecode(string $data): string
    {
        return (string) base64_decode(strtr($data, '-_', '+/') . str_repeat('=', (4 - strlen($data) % 4) % 4), true);
    }

    private static function toJson(array $data): string
    {
        return (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
