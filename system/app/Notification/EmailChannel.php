<?php

/**
 * سیستم اعلان (Notification System)
 * --------------------------------------
 * مرکز واحد برای همه‌ی پیام‌های کاربر: «کسی پستت را لایک کرد».
 *
 * نکته‌ی معماری (چرا این سیستم باارزش است؟):
 *   ماژول Like فقط رویداد post.liked منتشر می‌کند؛
 *   Notification گوش می‌دهد و به هر کانالی که کاربر خواسته می‌فرستد:
 *     - database (ذخیره در جدول notifications → زنگ اعلان سایت)
 *     - email / sms / telegram (خارجی)
 *
 * تنظیمات شخصی (Preference):
 *   هر کاربر می‌تواند برای هر نوع اعلان بگوید از کدام کانال بیاید؛
 *   مثل تنظیمات Instagram Notifications.
 *
 * این کلاس خودش Subscriber نیست — در ServiceProvider رویدادها به آن گره می‌خورند.
 */

declare(strict_types=1);

namespace App\Notification;

use App\Database\Connection;
use App\Utils\Logger\Logger;
use App\Utils\Str;
use RuntimeException;

/** کانال ایمیلی — در دمو واقعی ارسال نمی‌شود؛ فقط log (ادامه در Queue) */
final class EmailChannel implements NotificationChannel
{
    public function __construct(
        private readonly Logger $logger,
    ) {
    }

    public function name(): string
    {
        return 'email';
    }

    public function send(int $userId, string $title, string $message, array $meta = []): bool
    {
        // در سیستم واقعی: MailService->send(...) — این‌جا ثبت لاگ کافی است
        $this->logger->info("[EMAIL → user#{$userId}] {$title}: {$message}", $meta);
        return true;
    }
}
