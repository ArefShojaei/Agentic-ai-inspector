<?php

declare(strict_types=1);

namespace Shop\Adapters\Out\Notification;

use Shop\UseCases\Port\NotificationService;

/**
 * آداپتور خروجی دوم برای همان پورت: اطلاع‌رسانی SMS (شبیه‌سازی).
 * وجود این کلاس ثابت می‌کند تعویض کانال اطلاع‌رسانی، UseCase را لمس نمی‌کند.
 */
final class SmsNotificationService implements NotificationService
{
    public function orderPlaced(string $orderId, string $customer, int $total): void
    {
        echo "📱 [SMS] به {$customer}: سفارش {$orderId} ثبت شد؛ مبلغ "
            . number_format($total) . ' تومان — کتاب‌فروشی' . PHP_EOL;
    }

    public function paymentFailed(string $orderId, string $customer): void
    {
        echo "📱 [SMS] به {$customer}: پرداخت سفارش {$orderId} ناموفق بود — کتاب‌فروشی" . PHP_EOL;
    }
}
