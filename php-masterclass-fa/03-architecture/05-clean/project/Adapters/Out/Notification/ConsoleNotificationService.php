<?php

declare(strict_types=1);

namespace Shop\Adapters\Out\Notification;

use Shop\UseCases\Port\NotificationService;

/**
 * آداپتور خروجی: اطلاع‌رسانی کنسولی — چاپ مستقیم در خروجی اجرا.
 */
final class ConsoleNotificationService implements NotificationService
{
    public function orderPlaced(string $orderId, string $customer, int $total): void
    {
        echo "🔔 [کنسول] ایمیل «سفارش ثبت شد» برای {$customer} ارسال شد"
            . " — سفارش {$orderId} به مبلغ " . number_format($total) . ' تومان' . PHP_EOL;
    }

    public function paymentFailed(string $orderId, string $customer): void
    {
        echo "⚠️ [کنسول] پیام «پرداخت ناموفق» برای {$customer} ارسال شد"
            . " — سفارش {$orderId}" . PHP_EOL;
    }
}
