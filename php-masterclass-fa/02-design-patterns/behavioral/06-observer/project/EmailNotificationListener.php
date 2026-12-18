<?php

declare(strict_types=1);

/**
 * ناظر: ارسال ایمیل تأیید سفارش.
 * فقط به همین کار گوش می‌دهد و از وجود بقیه‌ی ناظران بی‌خبر است.
 */
final class EmailNotificationListener
{
    public function handle(OrderPlaced $event): void
    {
        echo "  [ایمیل] برای «{$event->customer}» ایمیل تأیید سفارش #{$event->orderId} ارسال شد.", PHP_EOL;
    }
}
