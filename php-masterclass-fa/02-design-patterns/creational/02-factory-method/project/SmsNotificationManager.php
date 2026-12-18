<?php

declare(strict_types=1);

require_once __DIR__ . '/Notification.php';
require_once __DIR__ . '/SmsNotification.php';
require_once __DIR__ . '/NotificationManager.php';

/**
 * خالق مشخص برای پیامک — فقط یک خط تصمیم دارد
 */
final class SmsNotificationManager extends NotificationManager
{
    public function __construct(private readonly string $senderNumber = '۵۰۰۰۴۳۲۱')
    {
    }

    protected function createNotification(): Notification
    {
        return new SmsNotification($this->senderNumber);
    }
}
