<?php

declare(strict_types=1);

/**
 * اعلان پوش — برای کاربرانی که اپ موبایل دارند؛ دیده‌شدنش را کاربر تایید می‌کند
 */
final class PushNotification implements Notification
{
    public function send(string $recipient, string $message): string
    {
        return "پوش به دستگاه {$recipient}: {$message} (تا وقتی اپ باز باشد دیده می‌شود)";
    }

    public function costPerMessage(): int
    {
        return 200; // هزینه‌ی سرویس FCM/APNs
    }

    public function channelName(): string
    {
        return 'پوش';
    }
}
