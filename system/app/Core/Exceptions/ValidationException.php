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

class ValidationException extends AppException
{
    protected int $statusCode = 422;

    public static function withErrors(array $errors, string $message = 'The given data was invalid.'): self
    {
        $exception = new self($message);
        $exception->extra = ['errors' => $errors];
        return $exception;
    }
}
