<?php

declare(strict_types=1);

namespace Cores\Language;

/**
 * Backed Enum — شمارش با مقدار اسکالر پشتیبان.
 * از PHP 8.1 به بعد Enums مجموعه‌ای ثابت از حالت‌های ممکن را
 * با type-safety کامل مدل می‌کنند.
 */
enum OrderStatus: string
{
    case Pending   = 'pending';
    case Paid      = 'paid';
    case Shipped   = 'shipped';
    case Cancelled = 'cancelled';

    /**
     * Whether transitioning to the next state is allowed.
     * بررسی مجاز بودن تغییر وضعیت — با expression match
     */
    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Pending   => \in_array($next, [self::Paid, self::Cancelled], true),
            self::Paid      => $next === self::Shipped,
            self::Shipped   => false,
            self::Cancelled => false,
        };
    }

    /** برچسب قابل نمایش برای کاربر نهایی */
    public function label(): string
    {
        return match ($this) {
            self::Pending   => 'در انتظار پرداخت',
            self::Paid      => 'پرداخت‌شده',
            self::Shipped   => 'ارسال‌شده',
            self::Cancelled => 'لغو‌شده',
        };
    }

    /**
     * Typed class constant (PHP 8.3) — ثابتِ تایپ‌دار کلاس
     */
    public const int MAX_TRANSITIONS_PER_DAY = 20;

    /** Build safely from a raw (possibly invalid) DB value */
    public static function tryFromOrNull(?string $value): ?self
    {
        return $value === null ? null : self::tryFrom($value);
    }
}

/**
 * Simple backed enum for currencies — ارزها
 */
enum Currency: string
{
    case IRR = 'IRR';
    case USD = 'USD';
    case EUR = 'EUR';

    /** تعدار رقم اعشار نمایشی برای هر ارز */
    public function decimalPlaces(): int
    {
        return match ($this) {
            self::IRR => 0,
            self::USD, self::EUR => 2,
        };
    }
}

/**
 * Backed enum for user roles — نقش‌های کاربر (قابل ساخت از رشته)
 */
enum Role: string
{
    case Guest    = 'guest';
    case Customer = 'customer';
    case Admin    = 'admin';

    private const array PERMISSIONS = [
        'guest'    => ['view', 'search'],
        'customer' => ['view', 'search', 'order', 'pay'],
        'admin'    => ['*'],
    ];

    /** آیا این نقش، دسترسیِ خواسته‌شده را دارد؟ */
    public function can(string $permission): bool
    {
        $permissions = match ($this) {
            self::Guest    => self::PERMISSIONS['guest'],
            self::Customer => self::PERMISSIONS['customer'],
            self::Admin    => self::PERMISSIONS['admin'],
        };

        return $permissions === ['*'] || \in_array($permission, $permissions, true);
    }
}
