<?php

/**
 * مدیریت سشن و کوکی (Session & Cookie Manager)
 * -------------------------------------------------
 * Session: نگه‌داری وضعیت کاربر بین درخواست‌ها (لاگین، سبد خرید، فلش‌مسیج).
 * HTTP ذاتاً «بی‌حافظه» است؛ سشن با یک شناسه‌ی تصادفی در کوکی این حافظه را می‌سازد.
 *
 * نکات امنیتی رعایت‌شده:
 *   - session_regenerate_id بعد از لاگین (جلوگیری از Session Fixation)
 *   - httponly: جاوااسکریپت به کوکی سشن دسترسی ندارد (ضد XSS)
 *   - samesite=Lax: درخواست‌های متقاطع کوکی را نمی‌آورند (ضد CSRF)
 *   - Flash Data: پیام «یک‌بارمصرف» بعد از خواندن حذف می‌شود
 */

declare(strict_types=1);

namespace App\Auth;

/**
 * مدیریت کوکی‌های امن (Cookie Manager)
 *
 * امن‌ترین حالت: ساختن یک کوکی signed با HMAC (مثل لاراول)
 * تا مهاجم نتواند مقدارش را جعل کند؛ حتی اگر payload را ببیند.
 */
final class CookieManager
{
    public function __construct(
        private readonly \App\Utils\Crypto $crypto,
    ) {
    }

    /** ساخت کوکی امضاشده و امن — مقدار خام هرگز مستقیم set نمی‌شود */
    public function set(string $name, mixed $value, int $minutes = 60 * 24 * 30): string
    {
        $payload = $this->crypto->sign(['v' => $value, 'exp' => time() + $minutes * 60]);

        if (PHP_SAPI !== 'cli') {
            setcookie($name, urlencode($payload), [
                'expires' => time() + $minutes * 60,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        return $payload; // در CLI مقدار برای تست برگردانده می‌شود
    }

    /** خواندن و تأیید امضای کوکی — دستکاری‌شده null می‌شود */
    public function get(string $name, mixed $default = null): mixed
    {
        $raw = $_COOKIE[$name] ?? null;
        if ($raw === null) {
            return $default;
        }

        $data = $this->crypto->unsign(urldecode((string) $raw));
        if ($data === null) {
            return $default; // امضا نامعتبر
        }

        // انقضا (مقدار داخل payload معتبرتر از کوکی است)
        if (($data['exp'] ?? 0) < time()) {
            return $default;
        }

        return $data['v'] ?? $default;
    }

    public function forget(string $name): void
    {
        if (PHP_SAPI !== 'cli') {
            setcookie($name, '', ['expires' => time() - 3600, 'path' => '/']);
        }
        unset($_COOKIE[$name]);
    }
}
