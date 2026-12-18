<?php

/**
 * ثبت لاگ (Logger)
 * ---------------------
 * رخدادهای برنامه را با سطح‌بندی (Level) و کانال‌بندی (Channel) ثبت می‌کند.
 *
 * سطوح استاندارد (RFC 5424):
 *   debug     → جزئیات توسعه (فقط حالت debug)
 *   info      → رخداد عادی («کاربر ثبت‌نام کرد»)
 *   warning   → چیزی مشکوک اما غیربحرانی («۳ بار تلاش ورود ناموفق»)
 *   error     → خطای واقعی («پرداخت شکست خورد»)
 *
 * کانال‌ها:
 *   - ChannelInterface → قرارداد مقصد لاگ (فایل، دیتابیس، ...)
 *   - FileChannel → نوشتن در فایل‌های روزانه (logs/app-2026-12-18.log)
 *   - EchoChannel  → چاپ مستقیم (برای CLI و دمو)
 *
 * نکته‌ی SOLID:
 *   Logger به «قرارداد» کانال وابسته است نه به فایل؛
 *   پس می‌توانی کانال دیتابیس/تلگرام اضافه کنی بدون تغییر Logger (OCP).
 */

declare(strict_types=1);

namespace App\Utils\Logger;

use DateTime;

/** کانال چاپ مستقیم — برای CLI و دموها */
final class EchoChannel implements ChannelInterface
{
    public function __construct(private readonly bool $withColor = true)
    {
    }

    public function write(DateTime $time, string $level, string $message, array $context): void
    {
        $color = match ($level) {
            'error' => "\033[31m",
            'warning' => "\033[33m",
            'info' => "\033[32m",
            default => "\033[90m",
        };
        $reset = "\033[0m";

        $line = sprintf('[%s] %s%s%s: %s', $time->format('H:i:s'), $color, strtoupper($level), $reset, $message);
        if ($context !== []) {
            $line .= ' ' . json_encode($context, JSON_UNESCAPED_UNICODE);
        }

        // فقط در CLI چاپ کن؛ در وب کاربردی نیست
        if (in_array(PHP_SAPI, ['cli', 'phpdbg'], true)) {
            fwrite(STDERR, $line . PHP_EOL);
        }
    }
}
