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

interface ChannelInterface
{
    /** نوشتن یک رکورد لاگ در مقصد */
    public function write(DateTime $time, string $level, string $message, array $context): void;
}
