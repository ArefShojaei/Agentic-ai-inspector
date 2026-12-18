<?php

/**
 * صف کارها (Queue System) + زمان‌بند (Scheduler)
 * ----------------------------------------------------
 * چرا صف؟
 *   کاربر ثبت‌نام می‌کند → باید ۳ ایمیل ارسال شود (خوش‌آمد + تأیید + خبرنامه)
 *   اگر همان‌جا ارسال کنیم، کاربر ۵ ثانیه منتظر می‌ماند!
 *   راه‌حل: کار «سنگین/کند/غیرحیاتی» را در صف بگذار و فوری جواب بده.
 *
 * جریان:
 *   dispatch(SendWelcomeEmailJob) → جدول jobs (status=pending)
 *   Worker (پروسه/cron جدا) → برداشتن → اجرا → موفق: done / ناموفق: retry
 *
 * Retry با Backoff:
 *   شکست ۱ → ۱۰ ثانیه بعد، شکست ۲ → ۳۰ ثانیه، شکست ۳ → ۹۰ ثانیه
 *   بعد از maxAttempts → جدول failed_jobs برای بررسی دستی
 *
 * Scheduler:
 *   «هر شب ۳ بامداد گزارش بگیر» — بدون cron line های متعدد،
 *   فقط یک cron خالص: * * * * * php console schedule:run
 */

declare(strict_types=1);

namespace App\Queue;

use App\Database\Connection;
use App\Utils\Logger\Logger;
use DateTime;

/**
 * قرارداد Job — هر کارِ صف‌شونده یک کلاس است (نه closure بی‌نام؛
 * چون باید serialize و بعداً اجرا شود).
 */
interface JobInterface
{
    /** اجرای واقعی کار */
    public function handle(): void;

    /** نام صف (اولویت‌بندی) — پیش‌فرض default */
    public function queue(): string;
}
