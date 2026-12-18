<?php

/**
 * مدیریت استثناها و خطاها (Exception & Error Handling)
 * --------------------------------------------------------
 * همه‌ی خطاهای برنامه از این دروازه عبور می‌کنند تا:
 *   ۱) برای کاربر یک پیام تمیز JSON/HTML برگردانده شود (نه stack trace ترسناک)
 *   ۲) خطا با جزئیات برای برنامه‌نویس log شود
 *
 * سلسله‌مراتب استثناهای برنامه:
 *   AppException (پایه)
 *     ├── ValidationException  → 422 (خطای اعتبارسنجی فرم)
 *     ├── AuthenticationException → 401 (نشسته یا توکن نامعتبر)
 *     ├── AuthorizationException  → 403 (لاگین است ولی اجازه ندارد)
 *     ├── NotFoundException       → 404 (این مسیر/منبع وجود ندارد)
 *     └── RateLimitException      → 429 (زیادی تلاش کردی)
 *
 * نکته‌ی طراحی:
 *   استثنا نوعی «کد وضعیت HTTP» را با خود حمل می‌کند؛
 *   بنابراین هندلر می‌داند چه کدی برگرداند بدون اینکه if/else بنویسد.
 */

declare(strict_types=1);

namespace App\Core\Exceptions;

use RuntimeException;

/** استثنای پایه‌ی برنامه — بقیه از آن ارث می‌برند */
class AppException extends RuntimeException
{
    /** کد وضعیت HTTP که به کاربر برگردانده می‌شود */
    protected int $statusCode = 500;

    /** داده‌های اضافی برای پاسخ (مثلاً خطاهای فیلدهای فرم) */
    protected array $extra = [];

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    public function extra(): array
    {
        return $this->extra;
    }
}
