<?php

declare(strict_types=1);

/**
 * پیاده‌سازی (Implementation) — محورِ «کانال ارسال»
 * هر کانال فقط می‌داند «چطور یک متن خام را تحویل بدهد»؛ از نوع پیام بی‌خبر است.
 */
interface NotificationChannel
{
    public function deliver(string $recipient, string $body): string;

    public function channelName(): string;

    /** حداکثر طول مجاز متن برای گزارش */
    public function maxBodyLength(): int;
}

final class EmailChannel implements NotificationChannel
{
    public function deliver(string $recipient, string $body): string
    {
        return "ایمیل به {$recipient}: {$body}";
    }

    public function channelName(): string
    {
        return 'ایمیل';
    }

    public function maxBodyLength(): int
    {
        return 100_000; // عملاً نامحدود
    }
}

final class SmsChannel implements NotificationChannel
{
    public function deliver(string $recipient, string $body): string
    {
        // پیامک واقعی به بلاک‌های ۷۰ کاراکرتی تقسیم می‌شود
        $blocks = (int) ceil(mb_strlen($body) / 70);

        return "پیامک به {$recipient} ({$blocks} بلاک): {$body}";
    }

    public function channelName(): string
    {
        return 'پیامک';
    }

    public function maxBodyLength(): int
    {
        return 6 * 70; // حداکثر ۶ بلاک
    }
}
