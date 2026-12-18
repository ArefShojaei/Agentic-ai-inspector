<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: سامانه‌ی اعلان با Bridge — انتزاع (نوع پیام) × پیاده‌سازی (کانال)
 * ۲ نوع پیام × ۲ کانال = ۴ ترکیب از فقط ۴ کلاس (نه ۴×۲=۸ کلاس ترکیبی).
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/NotificationChannel.php';
require_once __DIR__ . '/Notification.php';

/** کارخانه‌ی کوچک محلی برای خوانایی دمو (خود الگو نیازمندش نیست) */
function combination(Notification $message, string $recipient, array $data): string
{
    return $message->notify($recipient, $data);
}

$email = new EmailChannel();
$sms = new SmsChannel();

echo "══════ ۱) هشدار امنیتی از دو کانال (همان شیء انتزاع، دو پیاده‌سازی) ══════", PHP_EOL;
$alertData = ['ip' => '5.120.44.9', 'time' => '03:14'];
echo combination(new SecurityAlert($email), 'user@mail.ir', $alertData), PHP_EOL;
echo combination(new SecurityAlert($sms), '۰۹۱۲۳۴۵۶۷۸۹', $alertData), PHP_EOL;

echo PHP_EOL, "══════ ۲) یادآور پرداخت از دو کانال ══════", PHP_EOL;
$reminderData = ['amount' => 1_850_000, 'dueDate' => '۱۴۰۵/۰۹/۳۰'];
echo combination(new PaymentReminder($email), 'user@mail.ir', $reminderData), PHP_EOL;
echo combination(new PaymentReminder($sms), '۰۹۱۲۳۴۵۶۷۸۹', $reminderData), PHP_EOL;

echo PHP_EOL, "══════ ۳) محدودیتِ کانال در متنِ پیام (خودِ پل برش می‌زند) ══════", PHP_EOL;
// یک یادآورِ با متن طولانی: کانال پیامک ۶×۷۰ کاراکتر پشتیبانی می‌کند و انتزاع متن را fit می‌کند
$longData = ['amount' => 1_850_000, 'dueDate' => str_repeat('۱۴۰۵/۰۹/۳۰ ', 60)];
echo combination(new PaymentReminder($sms), '۰۹۱۲۳۴۵۶۷۸۹', $longData), PHP_EOL;

echo PHP_EOL, "══════ ۴) کلاس جدید در هر محور، بدون دست‌زدن به محور دیگر ══════", PHP_EOL;
// پیام جدید (پیشنهاد ویژه) با همان کانال‌ها — نه کانال تغییر کرد نه پیام‌های قبلی
final class PromoOffer extends Notification
{
    public function notify(string $recipient, array $data): string
    {
        return $this->channel->deliver(
            $recipient,
            '🎁 ' . $this->fitToChannel("تا {$data['percent']}٪ تخفیف ویژه برای شما!")
        );
    }
}

echo combination(new PromoOffer($email), 'user@mail.ir', ['percent' => 40]), PHP_EOL;
echo combination(new PromoOffer($sms), '۰۹۱۲۳۴۵۶۷۸۹', ['percent' => 40]), PHP_EOL;

echo PHP_EOL, '✔ دو محورِ مستقل: ۳ نوع پیام × ۲ کانال = ۶ رفتار با فقط ۵+۲ کلاس، نه ۶ کلاس ترکیبیِ «SecurityAlertSms» و امثالش.', PHP_EOL;
