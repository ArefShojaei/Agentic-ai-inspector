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

class SessionManager
{
    private bool $started = false;

    public function __construct(
        private readonly string $name = 'PHPLIB_SESSION',
    ) {
    }

    /** شروع سشن فقط یک‌بار (idempotent) */
    public function start(): void
    {
        if ($this->started || session_status() === PHP_SESSION_ACTIVE) {
            $this->started = true;
            return;
        }

        if (PHP_SAPI !== 'cli') {
            session_name($this->name);
            session_set_cookie_params([
                'httponly' => true,
                'samesite' => 'Lax',
                // 'secure' => true, // در production با HTTPS فعال کن
            ]);
            session_start();
        } else {
            // در CLI سشن واقعی نداریم؛ یک مخزن درون‌حافظه شبیه‌سازی می‌شود
            $_SESSION = $_SESSION ?? [];
        }

        $this->started = true;
    }

    /** نوشتن مقدار در سشن */
    public function put(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION[$key] = $value;
    }

    /** خواندن مقدار با کلید نقطه‌دار */
    public function get(string $key, mixed $default = null): mixed
    {
        $this->start();
        $current = $_SESSION;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return $default;
            }
            $current = $current[$segment];
        }
        return $current;
    }

    /** حذف کلید */
    public function forget(string $key): void
    {
        $this->start();
        unset($_SESSION[$key]);
    }

    /** پاک کردن کامل سشن (خروج کاربر) */
    public function flush(): void
    {
        $this->start();
        $_SESSION = [];
    }

    /**
     * Flash Data — پیامی که فقط برای درخواست بعدی می‌ماند.
     * مثال واقعی: «پست با موفقیت ساخته شد» بعد از redirect.
     */
    public function flash(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION['_flash'][$key] = $value;
    }

    /** خواندن و بلافاصله حذف flash */
    public function pullFlash(string $key, mixed $default = null): mixed
    {
        $this->start();
        $value = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);
        return $value;
    }

    /**
     * ورود کاربر: شناسه را ذخیره و id را از نو بساز (مهم!)
     * بدون regenerate، مهاجم می‌تواند session id از قبل خودش را تزریق کند.
     */
    public function loginUser(int $userId, bool $remember = false): void
    {
        $this->start();

        if (PHP_SAPI !== 'cli') {
            session_regenerate_id(true);
        }

        $_SESSION['user_id'] = $userId;
        $_SESSION['login_time'] = time();
        $_SESSION['is_remember'] = $remember;
    }

    public function logoutUser(): void
    {
        $this->flush();
        if (PHP_SAPI !== 'cli') {
            session_destroy();
        }
    }

    public function userId(): ?int
    {
        $id = $this->get('user_id');
        return $id === null ? null : (int) $id;
    }

    public function isLoggedIn(): bool
    {
        return $this->userId() !== null;
    }

    /** توکن CSRF سشن — اگر نیست می‌سازد */
    public function csrfToken(): string
    {
        $token = $this->get('_csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->put('_csrf_token', $token);
        }
        return $token;
    }
}
