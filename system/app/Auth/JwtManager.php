<?php

/**
 * سیستم JWT (JSON Web Token)
 * -------------------------------
 * استاندارد بی‌ state برای APIها: به‌جای نگه‌داشتن سشن روی سرور،
 * یک توکن امضاشده به کلاینت می‌دهیم که خودش هر بار می‌فرستد.
 *
 * ساختار JWT (سه بخش با نقطه):
 *   header.payload.signature
 *   {"alg":"HS256"} . {"sub":15,"exp":...} . HMAC_SHA256(...)
 *
 * جریان:
 *   ۱) سرور بعد از لاگین توکن می‌سازد (issue)
 *   ۲) کلاینت آن را در header می‌فرستد: Authorization: Bearer <token>
 *   ۳) سرور امضا را چک می‌کند (parse) — بدون هیچ دیتابیسی!
 *
 * نکته‌های امنیتی:
 *   - exp الزامی است (توکن بی‌عمر = کلید ابدی برای مهاجم)
 *   - امضا با hash_hmac و مقایسه با hash_equals (timing-safe)
 *   - پیامدهای JWT: خروج واقعی نمی‌شود مگر blacklist یا عمر کوتاه
 */

declare(strict_types=1);

namespace App\Auth;

use RuntimeException;

final class JwtManager
{
    private const ALGO = 'HS256';

    public function __construct(
        private readonly string $secret,
        private readonly int $defaultTtlSeconds = 3600,
    ) {
    }

    /**
     * ساخت توکن.
     *
     * @param array $claims داده‌های دلخواه: sub (شناسه کاربر)، role و ...
     * @param int|null $ttlSeconds عمر توکن؛ null → ttl پیش‌فرض
     */
    public function issue(array $claims, ?int $ttlSeconds = null): string
    {
        $issuedAt = time();
        $ttl = $ttlSeconds ?? $this->defaultTtlSeconds;

        $payload = array_merge($claims, [
            'iat' => $issuedAt,        // Issued At
            'exp' => $issuedAt + $ttl, // Expiration
        ]);

        $header = $this->base64Url((string) json_encode(['alg' => self::ALGO, 'typ' => 'JWT']));
        $body = $this->base64Url((string) json_encode($payload, JSON_UNESCAPED_UNICODE));
        $signature = $this->sign("{$header}.{$body}");

        return "{$header}.{$body}.{$signature}";
    }

    /**
     * بررسی و بازکردن توکن.
     * خطاها: فرمت اشتباه، امضای نامعتبر، انقضای عمر.
     */
    public function parse(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new RuntimeException('JWT format is invalid.');
        }

        [$header, $body, $signature] = $parts;

        // تأیید امضا (timing-safe)
        $expected = $this->sign("{$header}.{$body}");
        if (!hash_equals($expected, $signature)) {
            throw new RuntimeException('JWT signature is invalid.');
        }

        // هدر فقط باید الگوریتم ما باشد (جلوگیری از alg confusion attack)
        $headerData = json_decode($this->base64UrlDecode($header), true);
        if (($headerData['alg'] ?? '') !== self::ALGO) {
            throw new RuntimeException('JWT algorithm is not allowed.');
        }

        $claims = json_decode($this->base64UrlDecode($body), true);
        if (!is_array($claims)) {
            throw new RuntimeException('JWT payload is invalid.');
        }

        if (($claims['exp'] ?? 0) < time()) {
            throw new RuntimeException('JWT has expired.');
        }

        return $claims;
    }

    /** بررسی سریع اعتبار بدون Exception */
    public function isValid(string $token): bool
    {
        try {
            $this->parse($token);
            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    // ---------------- داخلی ----------------

    private function sign(string $data): string
    {
        return $this->base64Url(hash_hmac('sha256', $data, $this->secret, true));
    }

    /** Base64 URL-Safe (خارج + و / چون در URL مشکل‌سازند) */
    private function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        return (string) base64_decode(strtr($data, '-_', '+/'), true);
    }
}
