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

/** Logger اصلی — چند کانال، سطح قابل‌کنترل */
final class Logger
{
    public const DEBUG = 'debug';
    public const INFO = 'info';
    public const WARNING = 'warning';
    public const ERROR = 'error';

    /** حداقل سطح ثبت (debug < info < warning < error) */
    private const LEVELS = [self::DEBUG, self::INFO, self::WARNING, self::ERROR];

    /** @param ChannelInterface[] $channels */
    public function __construct(
        private readonly array $channels = [],
        private readonly string $minimumLevel = self::DEBUG,
    ) {
    }

    public function debug(string $message, array $context = []): void
    {
        $this->log(self::DEBUG, $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->log(self::INFO, $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->log(self::WARNING, $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->log(self::ERROR, $message, $context);
    }

    /** ثبت با سطح دلخواه — اگر زیر حداقل باشد، نادیده گرفته می‌شود */
    public function log(string $level, string $message, array $context = []): void
    {
        if (!in_array($level, self::LEVELS, true)) {
            $level = self::INFO;
        }

        if ($this->belowMinimum($level)) {
            return;
        }

        $time = new DateTime();
        foreach ($this->channels as $channel) {
            $channel->write($time, $level, $message, $context);
        }
    }

    private function belowMinimum(string $level): bool
    {
        return array_search($level, self::LEVELS, true) < array_search($this->minimumLevel, self::LEVELS, true);
    }
}
