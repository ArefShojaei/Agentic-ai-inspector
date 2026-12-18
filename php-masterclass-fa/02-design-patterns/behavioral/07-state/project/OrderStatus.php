<?php

declare(strict_types=1);

/**
 * وضعیت سفارش — قلب الگو با enum پیاده شده است.
 * هر وضعیت، انتقال‌های مجاز و رفتار خودش را بلد است.
 */
enum OrderStatus: string
{
    case Pending = 'pending';         // در انتظار پرداخت
    case Paid = 'paid';               // پرداخت‌شده
    case Shipped = 'shipped';         // ارسال‌شده
    case Delivered = 'delivered';     // تحویل‌شده
    case Cancelled = 'cancelled';     // لغوشده

    /** انتقال‌های مجاز از این وضعیت — تنها منبع حقیقت */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending   => [self::Paid, self::Cancelled],
            self::Paid       => [self::Shipped, self::Cancelled],
            self::Shipped    => [self::Delivered],
            self::Delivered  => [], // پایان چرخه
            self::Cancelled  => [], // پایان چرخه
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /** رفتار وابسته به وضعیت: آیا اصلاً هنوز می‌توان سفارش را لغو کرد؟ */
    public function cancellable(): bool
    {
        return $this === self::Pending || $this === self::Paid;
    }

    /** رفتار وابسته به وضعیت: مبلغ قابل بازگشت */
    public function refundableAmount(int $paid): int
    {
        return match ($this) {
            self::Paid, self::Shipped => $paid, // هنوز به دست مشتری نرسیده؛ کامل برمی‌گردد
            self::Pending            => 0,     // هنوز پرداخت نشده چیزی برای بازگشت نیست
            self::Delivered, self::Cancelled => 0, // تحویل‌شده یا قبلاً لغو/بازگشت‌داده شده
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending   => 'در انتظار پرداخت',
            self::Paid      => 'پرداخت‌شده',
            self::Shipped   => 'ارسال‌شده',
            self::Delivered  => 'تحویل‌شده',
            self::Cancelled => 'لغوشده',
        };
    }
}
