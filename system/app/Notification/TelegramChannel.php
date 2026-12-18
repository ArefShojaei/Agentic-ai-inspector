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

/** کانال تلگرامی — با Bot API (در ماژول Telegram کامل پیاده شده) */
final class TelegramChannel implements NotificationChannel
{
    public function __construct(
        private readonly \App\Telegram\TelegramClient $client,
        private readonly Connection $connection,
        private readonly Logger $logger,
    ) {
    }

    public function name(): string
    {
        return 'telegram';
    }

    public function send(int $userId, string $title, string $message, array $meta = []): bool
    {
        // chat_id کاربر از جدول telegram_links خوانده می‌شود
        $link = $this->connection->selectOne(
            'SELECT chat_id FROM telegram_links WHERE user_id = ?',
            [$userId]
        );

        if ($link === null) {
            $this->logger->warning('Telegram notification skipped — user not linked', ['user_id' => $userId]);
            return false;
        }

        $text = "<b>" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "</b>\n" . htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        return $this->client->sendMessage((int) $link['chat_id'], $text);
    }
}
