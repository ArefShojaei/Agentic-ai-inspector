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

/**
 * قالب اعلان (Notification Template)
 * قالب‌ها type-محور هستند: 'post.liked' → title/body مشخص
 */
final class NotificationTemplate
{
    /** @var array<string, callable> */
    private array $templates = [];

    /** ثبت قالب برای یک نوع اعلان */
    public function register(string $type, callable $renderer): void
    {
        $this->templates[$type] = $renderer;
    }

    /**
     * رندر قالب با داده‌ی رویداد.
     * اگر قالبی نبود، از fallback عمومی استفاده می‌شود.
     */
    public function render(string $type, array $data): array
    {
        if (isset($this->templates[$type])) {
            return ($this->templates[$type])($data);
        }

        return [
            'title' => 'اعلان جدید',
            'message' => 'رویدادی در حساب شما رخ داده است.',
        ];
    }
}
