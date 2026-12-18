<?php

declare(strict_types=1);

require_once __DIR__ . '/Notification.php';
require_once __DIR__ . '/EmailNotification.php';
require_once __DIR__ . '/NotificationManager.php';

/**
 * خالق مشخص (Concrete Creator) برای کانال ایمیل.
 * تنها کارش این است که بگوید «ماست‌مالی‌شده»ی این کانال چه هست — بقیه‌ی فرایند از والد می‌آید.
 */
final class EmailNotificationManager extends NotificationManager
{
    protected function createNotification(): Notification
    {
        return new EmailNotification(fromAddress: 'orders@shop.ir');
    }
}
