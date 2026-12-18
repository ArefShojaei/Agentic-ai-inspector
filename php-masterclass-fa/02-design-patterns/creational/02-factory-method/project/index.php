<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: سامانه‌ی اعلان چندکاناله با Factory Method
 * هر کانال (ایمیل/پیامک/پوش) یک «خالق» دارد؛ منطق مشترک ارسال و گزارش در والد است.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/Notification.php';
require_once __DIR__ . '/NotificationManager.php';
require_once __DIR__ . '/EmailNotificationManager.php';
require_once __DIR__ . '/SmsNotificationManager.php';
require_once __DIR__ . '/PushNotificationManager.php';

/**
 * کد مشتری: با «خالق» کار می‌کند و اصلاً خبر ندارد EmailNotification یا SmsNotification وجود دارد.
 * این تابع را می‌توان با هر NotificationManager دیگری صدا زد — مثلاً mock در تست
 */
function blast(NotificationManager $manager, string $recipient, string $message): string
{
    return $manager->notify($recipient, $message);
}

echo "══════ کانال ایمیل: خبرنامه‌ی هفتگی ══════", PHP_EOL;
$email = new EmailNotificationManager();
echo blast($email, 'zahra@example.ir', 'هفته‌نامه شماره ۴۲ منتشر شد'), PHP_EOL;
echo blast($email, 'amir@example.ir', 'هفته‌نامه شماره ۴۲ منتشر شد'), PHP_EOL;

echo PHP_EOL, "══════ کانال پیامک: کد تایید ══════", PHP_EOL;
$sms = new SmsNotificationManager(senderNumber: '۵۰۰۰۹۹۹۹');
echo blast($sms, '۰۹۱۲۱۲۳۴۵۶۷', 'کد تایید ورود شما: ۴۸۲۱'), PHP_EOL;

echo PHP_EOL, "══════ کانال پوش: پیشنهاد ویژه ══════", PHP_EOL;
$push = new PushNotificationManager();
echo blast($push, 'device-a1b2', 'حراج پاییزه تا ۴۰٪ تخفیف'), PHP_EOL;

echo PHP_EOL, "══════ گزارش مالی از دل والد (بدون دانستن نوع کانال) ══════", PHP_EOL;
foreach (['ایمیل' => $email, 'پیامک' => $sms, 'پوش' => $push] as $name => $manager) {
    echo "— گزارش {$name}:", PHP_EOL, $manager->report(), PHP_EOL;
    echo '  جمع هزینه: ', number_format($manager->totalCost()), ' ریال', PHP_EOL;
}

echo PHP_EOL, '✔ notify/totalCost/report فقط در والد نوشته شده‌اند؛ کانال جدید یعنی یک کلاس محصول + یک کلاس خالق، بدون دست‌زدن به منطق موجود.', PHP_EOL;
