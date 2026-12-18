<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی Bridge (پل)
 * دو انتزاع (هشدار/یادآور) × دو کانال (ایمیل/پیامک) = فقط ۴ کلاس، نه ۴×۲
 * اجرا: php example/bridge.php
 */

// ---- پیاده‌سازی (Implementation): کانال ارسال ----
interface Channel
{
    public function send(string $target, string $text): string;
}

final class EmailChannel implements Channel
{
    public function send(string $target, string $text): string
    {
        return "ایمیل به {$target}: {$text}";
    }
}

final class SmsChannel implements Channel
{
    public function send(string $target, string $text): string
    {
        return "پیامک به {$target}: {$text}";
    }
}

// ---- انتزاع (Abstraction): نوع پیام ----
abstract class Message
{
    // 🌉 پل: انتزاعِ پیام، «یک کانال» را در خود نگه می‌دارد، نه اینکه از آن ارث ببرد
    public function __construct(protected readonly Channel $channel)
    {
    }

    abstract public function notify(string $target, string $subject): string;
}

final class Alert extends Message
{
    public function notify(string $target, string $subject): string
    {
        return $this->channel->send($target, "🚨 هشدار فوری — {$subject}");
    }
}

final class Reminder extends Message
{
    public function notify(string $target, string $subject): string
    {
        return $this->channel->send($target, "⏰ یادآوری — {$subject}");
    }
}

// ---- ترکیب آزادانه‌ی دو محور، بدون کلاس ترکیبی ----
echo (new Alert(new EmailChannel()))->notify('admin@shop.ir', 'سرور دانلود است'), PHP_EOL;
echo (new Reminder(new SmsChannel()))->notify('۰۹۱۲...', 'جلسه ساعت ۱۷'), PHP_EOL;
