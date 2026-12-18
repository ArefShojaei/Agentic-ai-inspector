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

/** قرارداد انتقال HTTP — آداپتور زیرساخت */
interface TransportInterface
{
    public function post(string $url, array $data): array;
}
