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
 * تنظیمات اعلان کاربر (Notification Preferences)
 * هر کاربر برای هر نوع اعلان، کانال‌های فعالش را انتخاب می‌کند.
 */
final class PreferenceManager
{
    public function __construct(
        private readonly Connection $connection,
    ) {
        $this->connection->execute(
            'CREATE TABLE IF NOT EXISTS notification_preferences (
                user_id INTEGER,
                type VARCHAR(100),
                channels VARCHAR(255),
                PRIMARY KEY (user_id, type)
            )'
        );
    }

    /** ذخیره‌ی انتخاب کاربر: channels مثل ['database','email'] */
    public function set(int $userId, string $type, array $channels): void
    {
        $this->connection->execute(
            'INSERT OR REPLACE INTO notification_preferences (user_id, type, channels)
             VALUES (?, ?, ?)',
            [$userId, $type, implode(',', $channels)]
        );
    }

    /** کانال‌های فعال برای نوع اعلان — پیش‌فرض: فقط database */
    public function channelsFor(int $userId, string $type): array
    {
        $row = $this->connection->selectOne(
            'SELECT channels FROM notification_preferences WHERE user_id = ? AND type = ?',
            [$userId, $type]
        );

        if ($row === null) {
            return ['database'];
        }

        $channels = array_filter(explode(',', (string) $row['channels']));
        return $channels === [] ? ['database'] : $channels;
    }
}
