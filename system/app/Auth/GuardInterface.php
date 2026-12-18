<?php

/**
 * احراز هویت (Authentication Manager)
 * ---------------------------------------
 * «تو کیستی؟» — دو Guard (محافظ) برای دو سناریو:
 *
 *   SessionGuard → برای وب‌سایت‌ها (لاگین با کوکی سشن)
 *   JwtGuard     → برای APIها (توکن در هدر Authorization)
 *
 * AuthService منطق مشترک (register/login/logout) را نگه می‌دارد و
 * بسته به شرایط، از Guard مناسب می‌پرسد: «کاربر فعلی کیست؟»
 *
 * نکته‌ی SOLID:
 *   GuardInterface را ببین: افزودن OAuth2/Guard جدید فقط یک کلاس است؛
 *   AuthService و کنترلرها حتی نمی‌فهمند (LSP).
 */

declare(strict_types=1);

namespace App\Auth;

use App\Core\Application;
use App\Core\Exceptions\AuthenticationException;
use App\Utils\Logger\Logger;

/** قرارداد هر Guard: پیدا کردن کاربر فعلی از منبع اعتبار خودش */
interface GuardInterface
{
    /** کاربر فعلی یا null */
    public function user(): ?array;

    /** ورود کاربر با id */
    public function login(int $userId): void;

    /** خروج */
    public function logout(): void;
}
