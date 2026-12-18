<?php

declare(strict_types=1);

require_once __DIR__ . '/Notification.php';
require_once __DIR__ . '/PushNotification.php';
require_once __DIR__ . '/NotificationManager.php';

/**
 * خالق مشخص برای پوش موبایل — فقط یک خط تصمیم دارد
 */
final class PushNotificationManager extends NotificationManager
{
    protected function createNotification(): Notification
    {
        return new PushNotification();
    }
}
