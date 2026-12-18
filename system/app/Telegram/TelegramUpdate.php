<?php

/**
 * ربات تلگرام (Telegram Bot)
 * ------------------------------
 * سه بخش:
 *   TelegramClient → ارسال فراخوانی‌های API متد Bot (sendMessage, getUpdates...)
 *   Update/CommandRouter → پردازش پیام ورودی و مسیریابی به /commands
 *   BotController      → منطق ربات‌های واقعی: /start, /post, پشتیبانی
 *
 * نحوه‌ی کار ربات واقعی:
 *   ۱) BotFather توکن می‌دهد
 *   ۲) getUpdates (polling) یا Webhook (سبک‌تر) پیام‌ها را می‌آورد
 *   ۳) هر پیام به CommandRouter می‌رود → متد کنترلر اجرا می‌شود
 *
 * نکته‌ی معماری:
 *   TransportInterface جدا شده تا در دمو/تست HTTP واقعی نزنیم؛
 *   HttpTransport واقعی با cURL است (در پروژه‌ی واقعی فعال کنید).
 *   این یعنی « Ports & Adapters »: منطق از زیرساخت مستقل است.
 */

declare(strict_types=1);

namespace App\Telegram;

/**
 * آبجکت Update — پیامِ رسیده از تلگرام به شکل شیء تمیز
 * (به‌جای آدرای‌های تو در توی JSON خام)
 */
final class TelegramUpdate
{
    private function __construct(
        public readonly int $updateId,
        public readonly ?int $chatId,
        public readonly ?int $fromUserId,
        public readonly string $text,
        public readonly ?string $callbackData,
    ) {
    }

    /** ساخت از JSON خام تلگرام */
    public static function fromPayload(array $update): self
    {
        $message = $update['message'] ?? $update['edited_message'] ?? null;
        $callback = $update['callback_query'] ?? null;

        if ($message !== null) {
            return new self(
                (int) ($update['update_id'] ?? 0),
                isset($message['chat']['id']) ? (int) $message['chat']['id'] : null,
                isset($message['from']['id']) ? (int) $message['from']['id'] : null,
                (string) ($message['text'] ?? ''),
                null,
            );
        }

        if ($callback !== null) {
            return new self(
                (int) ($update['update_id'] ?? 0),
                isset($callback['message']['chat']['id']) ? (int) $callback['message']['chat']['id'] : null,
                isset($callback['from']['id']) ? (int) $callback['from']['id'] : null,
                '',
                (string) ($callback['data'] ?? ''),
            );
        }

        return new self((int) ($update['update_id'] ?? 0), null, null, '', null);
    }

    /** آیا این update پیام متنی است؟ */
    public function isMessage(): bool
    {
        return $this->text !== '';
    }

    /** آیا callback دکمه‌ی شیشه‌ای است؟ */
    public function isCallback(): bool
    {
        return $this->callbackData !== null;
    }
}
