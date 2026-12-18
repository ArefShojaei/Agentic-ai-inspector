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
 * کلاینت Bot API
 * https://core.telegram.org/bots/api
 */
final class TelegramClient
{
    private const API_BASE = 'https://api.telegram.org/bot';

    public function __construct(
        private readonly string $token,
        private readonly TransportInterface $transport,
    ) {
    }

    /** ارسال پیام متنی (HTML parse mode) */
    public function sendMessage(int|string $chatId, string $text, array $options = []): bool
    {
        $response = $this->transport->post($this->url('sendMessage'), array_merge([
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
        ], $options));

        return (bool) ($response['ok'] ?? false);
    }

    /** ارسال شکل‌های بیشتر: عکس/سند با sendPhoto/sendDocument */
    public function sendPhoto(int|string $chatId, string $photoUrl, string $caption = ''): bool
    {
        $response = $this->transport->post($this->url('sendPhoto'), [
            'chat_id' => $chatId,
            'photo' => $photoUrl,
            'caption' => $caption,
        ]);

        return (bool) ($response['ok'] ?? false);
    }

    /** پاسخ به Inline Keyboard (callback_query) */
    public function answerCallback(string $callbackQueryId, string $text = ''): bool
    {
        $response = $this->transport->post($this->url('answerCallbackQuery'), [
            'callback_query_id' => $callbackQueryId,
            'text' => $text,
        ]);

        return (bool) ($response['ok'] ?? false);
    }

    /** تنظیم Webhook — تلگرام هر update را به این URL POST می‌زند */
    public function setWebhook(string $url, string $secretToken = ''): bool
    {
        $response = $this->transport->post($this->url('setWebhook'), array_filter([
            'url' => $url,
            'secret_token' => $secretToken,
        ]));

        return (bool) ($response['ok'] ?? false);
    }

    /**
     * دریافت Updateها (سبک Polling — برای dev بدون دامنه/SSL)
     * @return array آرایه‌ی updateهای جدید
     */
    public function getUpdates(int $offset = 0, int $timeout = 0): array
    {
        $response = $this->transport->post($this->url('getUpdates'), [
            'offset' => $offset,
            'timeout' => $timeout,
        ]);

        return is_array($response['result'] ?? null) ? $response['result'] : [];
    }

    /** کار با API متدهای دیگر (forwardMessage, kickChatMember و ...) */
    public function call(string $method, array $data): array
    {
        return $this->transport->post($this->url($method), $data);
    }

    private function url(string $method): string
    {
        return self::API_BASE . $this->token . '/' . $method;
    }
}
