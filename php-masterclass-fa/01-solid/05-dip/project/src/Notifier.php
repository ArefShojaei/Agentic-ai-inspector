<?php

declare(strict_types=1);

/**
 * قرارداد کانال نوتیفیکیشن — کل سیستم (سرویس، کانتینر، تست‌ها) فقط همین را می‌شناسد.
 * کانال جدید = پیاده‌سازیِ جدید + یک خط بایند در کانتینر.
 */
interface Notifier
{
    public function channelName(): string;

    public function send(string $recipient, string $message): DeliveryResult;
}
