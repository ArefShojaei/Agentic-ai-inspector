<?php

declare(strict_types=1);

/**
 * اعلان ایمیلی — قالب HTML می‌سازد و شبیه‌سازی می‌کند ارسال می‌شود
 */
final class EmailNotification implements Notification
{
    public function __construct(private readonly string $fromAddress = 'no-reply@shop.ir')
    {
    }

    public function send(string $recipient, string $message): string
    {
        $subject = 'اطلاع‌رسانی فروشگاه';

        return "ایمیل از {$this->fromAddress} به {$recipient} («{$subject}»): {$message}";
    }

    public function costPerMessage(): int
    {
        return 0; // ارسال SMTP تقریباً مجانی است
    }

    public function channelName(): string
    {
        return 'ایمیل';
    }
}
