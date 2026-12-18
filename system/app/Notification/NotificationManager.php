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
 * مدیر اعلان‌ها — همه‌ی اجزا را هماهنگ می‌کند.
 *
 *   $notifier->notify($user, 'post.liked', $data);
 *
 * جریان:
 *   ۱) قالب برای این نوع رندر می‌شود
 *   ۲) preference کاربر خوانده می‌شود
 *   ۳) روی هر کانالِ فعال ارسال می‌شود
 */
final class NotificationManager
{
    public function __construct(
        /** @var NotificationChannel[] */
        private readonly array $channels,
        private readonly NotificationTemplate $templates,
        private readonly PreferenceManager $preferences,
        private readonly Connection $connection,
    ) {
    }

    /** ارسال اعلان به کاربر از کانال‌های انتخابی خودش */
    public function notify(int $userId, string $type, array $data = []): array
    {
        $rendered = $this->templates->render($type, $data);
        $enabledChannels = $this->preferences->channelsFor($userId, $type);

        $results = [];
        foreach ($this->channels as $channel) {
            if (in_array($channel->name(), $enabledChannels, true)) {
                $results[$channel->name()] = $channel->send(
                    $userId,
                    (string) $rendered['title'],
                    (string) $rendered['message'],
                    $data
                );
            }
        }

        return $results;
    }

    /** لیست اعلان‌های خوانده‌نشده‌ی کاربر (badge زنگ) */
    public function unread(int $userId, int $limit = 20): array
    {
        return $this->connection->select(
            'SELECT id, title, message, created_at FROM notifications
             WHERE user_id = ? AND read_at IS NULL
             ORDER BY id DESC LIMIT ' . max(1, $limit),
            [$userId]
        );
    }

    /** علامت‌گذاری به‌عنوان خوانده‌شده */
    public function markRead(int $notificationId, int $userId): void
    {
        $this->connection->execute(
            'UPDATE notifications SET read_at = datetime(\'now\') WHERE id = ? AND user_id = ?',
            [$notificationId, $userId]
        );
    }

    /** علامت‌گذاری همه (دکمه‌ی Mark all as read) */
    public function markAllRead(int $userId): void
    {
        $this->connection->execute(
            'UPDATE notifications SET read_at = datetime(\'now\') WHERE user_id = ? AND read_at IS NULL',
            [$userId]
        );
    }

    /** شمارش خوانده‌نشده‌ها — عدد داخل زنگ اعلان */
    public function unreadCount(int $userId): int
    {
        return (int) ($this->connection->selectOne(
            'SELECT COUNT(*) AS c FROM notifications WHERE user_id = ? AND read_at IS NULL',
            [$userId]
        )['c'] ?? 0);
    }
}
