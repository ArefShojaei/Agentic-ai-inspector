<?php

declare(strict_types=1);

/**
 * اعلان پیامکی — متن را به بلاک‌های ۷۰ کاراکتری می‌شکند (رفتار واقعی پنل‌های پیامک)
 */
final class SmsNotification implements Notification
{
    private const int MAX_CHARS = 70;

    public function __construct(private readonly string $senderNumber = '۵۰۰۰۱۲۳۴')
    {
    }

    public function send(string $recipient, string $message): string
    {
        // شبیه‌سازی: چقدر از پیام در یک بلاک جا می‌شود؟
        $blocks = (int) ceil(mb_strlen($message) / self::MAX_CHARS);

        return "پیامک از {$this->senderNumber} به {$recipient} در {$blocks} بلاک: {$message}";
    }

    public function costPerMessage(): int
    {
        return 1_500; // ریال به‌ازای هر بلاک
    }

    public function channelName(): string
    {
        return 'پیامک';
    }
}
