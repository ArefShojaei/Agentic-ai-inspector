<?php

declare(strict_types=1);

/**
 * محصول (Product): اینترفیس مشترک همه‌ی اعلان‌ها
 */
interface Notification
{
    /** ارسال اعلان؛ خروجی، گزارش کار است */
    public function send(string $recipient, string $message): string;

    /** هزینه‌ی تقریبی هر ارسال (ریال) برای گزارش مالی */
    public function costPerMessage(): int;

    public function channelName(): string;
}
