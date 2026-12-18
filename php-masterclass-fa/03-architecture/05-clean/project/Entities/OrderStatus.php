<?php

declare(strict_types=1);

namespace Shop\Entities;

/**
 * وضعیت سفارش — enum رشته‌ای PHP 8.1.
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';

    /** برچسب فارسی برای نمایش */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'در انتظار پرداخت',
            self::Paid => 'پرداخت‌شده',
            self::Failed => 'ناموفق',
        };
    }
}
