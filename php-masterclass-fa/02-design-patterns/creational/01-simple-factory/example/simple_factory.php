<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی Simple Factory (کارخانه‌ی ساده)
 * اجرا: php example/simple_factory.php
 */

interface Notifier
{
    public function send(string $message): string;
}

final class EmailNotifier implements Notifier
{
    public function send(string $message): string
    {
        return "ایمیل ارسال شد: {$message}";
    }
}

final class SmsNotifier implements Notifier
{
    public function send(string $message): string
    {
        return "پیامک ارسال شد: {$message}";
    }
}

final class NotifierFactory
{
    /** کارخانه‌ی ساده: یک متد استاتیک که پارامتر را به کلاس مشخص ترجمه می‌کند */
    public static function create(string $channel): Notifier
    {
        // در PHP 8 به بعد، match جایگزین تمیزِ switch است
        return match ($channel) {
            'email' => new EmailNotifier(),
            'sms'   => new SmsNotifier(),
            default => throw new InvalidArgumentException("کانال ناشناخته: {$channel}"),
        };
    }
}

// ---- کد مشتری: فقط می‌گوید «چه می‌خواهم»، نه «چطور ساخته می‌شود» ----
echo NotifierFactory::create('email')->send('سفارش شما ثبت شد'), PHP_EOL;
echo NotifierFactory::create('sms')->send('کد تایید: ۱۲۳۴'), PHP_EOL;
