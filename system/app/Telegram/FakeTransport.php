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

/** انتقال شبیه‌سازی‌شده — پاسخ‌ها را log می‌کند و ok برمی‌گرداند (برای دمو/تست) */
final class FakeTransport implements TransportInterface
{
    /** @var array<int, array{url: string, data: array}> درخواست‌های ثبت‌شده */
    public array $requests = [];

    public function __construct(
        private readonly ?\App\Utils\Logger\Logger $logger = null,
    ) {
    }

    public function post(string $url, array $data): array
    {
        $this->requests[] = ['url' => $url, 'data' => $data];

        if ($this->logger !== null) {
            $method = basename(parse_url($url, PHP_URL_PATH) ?: '');
            $chat = $data['chat_id'] ?? '?';
            $text = $data['text'] ?? '';
            $this->logger->info("[TELEGRAM → chat#{$chat}] ({$method}) {$text}");
        }

        return ['ok' => true, 'result' => ['message_id' => random_int(1000, 9999)]];
    }
}
