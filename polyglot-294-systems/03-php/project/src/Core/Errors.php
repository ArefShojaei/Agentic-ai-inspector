<?php

declare(strict_types=1);

namespace Mini\Core;

use RuntimeException;

/**
 * Exception Hierarchy (#15) — به‌جای array shape از کلاس‌های واقعی استفاده می‌کنیم.
 */
abstract class AppError extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 500)
    {
        parent::__construct($message);
    }
}

final class ValidationError extends AppError
{
    /** @param array<string, string[]> $errors */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('اعتبارسنجی داده ناموفق بود', 422);
    }
}

class NotFoundError extends AppError
{
    public function __construct(string $what)
    {
        parent::__construct("{$what} یافت نشد", 404);
    }
}

final class AuthError extends AppError
{
    public function __construct(string $message, int $status = 401)
    {
        parent::__construct($message, $status);
    }
}

final class ForbiddenError extends AppError
{
    public function __construct(string $message = 'برای این عملیات مجوز ندارید')
    {
        parent::__construct($message, 403);
    }
}

/** خطای «مسیر یافت نشد» — Exception Handler (#15) به 404 تبدیلش می‌کند */
final class RouteNotFoundError extends NotFoundError
{
    public function __construct(string $method, string $path)
    {
        parent::__construct("مسیر «{$method} {$path}»");
    }
}

/** هنگام conflict (مثل ایمیل تکراری) */
final class ConflictError extends AppError
{
    public function __construct(string $message)
    {
        parent::__construct($message, 409);
    }
}
