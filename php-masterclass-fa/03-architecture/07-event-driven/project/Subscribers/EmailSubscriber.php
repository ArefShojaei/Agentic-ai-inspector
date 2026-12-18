<?php

declare(strict_types=1);

namespace EventDriven\Subscribers;

use EventDriven\Domain\OrderPlaced;

/**
 * مشترک ایمیل — فاکتور را برای مشتری می‌فرستد.
 * برای دموی «سرویس خراب»، کلید smtpDown را دارد.
 */
final class EmailSubscriber
{
    public function __construct(private bool $smtpDown = false)
    {
    }

    public function onOrderPlaced(OrderPlaced $event): void
    {
        if ($this->smtpDown) {
            throw new \RuntimeException('سرویس SMTP پاسخ نمی‌دهد (timeout بعد از ۳۰ ثانیه)');
        }
        echo "📧 [ایمیل] فاکتور سفارش {$event->orderId} برای «{$event->customer}» ارسال شد" . PHP_EOL;
    }

    public function repair(): void
    {
        $this->smtpDown = false;
    }
}
