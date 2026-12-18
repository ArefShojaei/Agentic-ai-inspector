<?php

declare(strict_types=1);

/**
 * خالق (Creator): منطق «چطور اعلان‌ها ارسال، شمارش و گزارش می‌شوند» اینجاست — مستقل از نوع اعلان.
 * متدِ کارخانه‌ی createNotification() فقط تعریف شده؛ هر فرزند تصمیمش را خودش می‌دهد.
 */
abstract class NotificationManager
{
    /** @var array<int, array{channel: string, recipient: string, cost: int}> */
    private array $sent = [];

    /** متد کارخانه (Factory Method): تنها نقطه‌ای که زیرکلاس باید پرش کند */
    abstract protected function createNotification(): Notification;

    /**
     * عملیات اصلی: «فریم‌ورک ارسال» — بدون هیچ new و بدون if روی نوع اعلان.
     * این متد تمیز می‌ماند چون محصولش را از createNotification() می‌گیرد، نه از سازنده‌ی مستقیم.
     */
    public function notify(string $recipient, string $message): string
    {
        $notification = $this->createNotification();
        $result = $notification->send($recipient, $message);

        $this->sent[] = [
            'channel'   => $notification->channelName(),
            'recipient' => $recipient,
            'cost'      => $notification->costPerMessage(),
        ];

        return $result;
    }

    /** جمع هزینه‌ی ریالی ارسال‌های این مدیر — باز هم مستقل از نوع کانال */
    public function totalCost(): int
    {
        $total = 0;

        foreach ($this->sent as $entry) {
            $total += $entry['cost'];
        }

        return $total;
    }

    /** گزارش خوانا از ارسال‌های ثبت‌شده */
    public function report(): string
    {
        if ($this->sent === []) {
            return '(هیچ ارسالی ثبت نشده است)';
        }

        $lines = [];

        foreach ($this->sent as $i => $entry) {
            $lines[] = sprintf(
                '%d) %s → %s (%s ریال)',
                $i + 1,
                $entry['channel'],
                $entry['recipient'],
                number_format($entry['cost']),
            );
        }

        return implode(PHP_EOL, $lines);
    }
}
