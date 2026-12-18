<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: سیستم نوتیفیکیشن (Mail/SMS/Slack) با DI Container خودنویس
 * اجرا:  php project/index.php
 */

require_once __DIR__ . '/src/DeliveryResult.php';
require_once __DIR__ . '/src/Notifier.php';
require_once __DIR__ . '/src/Logger.php';
require_once __DIR__ . '/src/SmtpTransport.php';
require_once __DIR__ . '/src/SmsGateway.php';
require_once __DIR__ . '/src/SlackClient.php';
require_once __DIR__ . '/src/MailNotifier.php';
require_once __DIR__ . '/src/SmsNotifier.php';
require_once __DIR__ . '/src/SlackNotifier.php';
require_once __DIR__ . '/src/FailingNotifier.php';
require_once __DIR__ . '/src/NotificationService.php';
require_once __DIR__ . '/src/Container.php';

/**
 * نقطه‌ی ترکیب (Composition Root): «تنها جایی» که می‌داند کدام پیاده‌سازی وصل شود.
 * تعویضِ کانالِ پیش‌فرض = فقط همین یک خط بایند؛ NotificationService دست‌نخورده می‌ماند.
 */
function bootContainer(string $defaultChannelClass): Container
{
    $container = new Container();
    $container->bind(Notifier::class, $defaultChannelClass); // ← خطِ طلاییِ تعویض درگاه
    return $container;
}

echo str_repeat('=', 58) . PHP_EOL;
echo '  سیستم نوتیفیکیشن — پروژه‌ی اصل وارونگی وابستگی' . PHP_EOL;
echo str_repeat('=', 58) . PHP_EOL . PHP_EOL;

// --- سناریوی ۱: کانال پیش‌فرض = ایمیل ---
$container = bootContainer(MailNotifier::class);
$service = $container->get(NotificationService::class); // وابستگی‌ها خودکار حل شدند

echo 'سناریوی ۱ (کانال: ایمیل):' . PHP_EOL;
$service->notify('ali@example.com', 'سفارش شما ارسال شد.');

// --- سناریوی ۲: تعویض درگاه به پیامک؛ فقط با عوض کردن یک خطِ بایند ---
$container2 = bootContainer(SmsNotifier::class);
$service2 = $container2->get(NotificationService::class);

echo PHP_EOL . 'سناریوی ۲ (کانال: پیامک — همان سرویس، فقط بایند عوض شد):' . PHP_EOL;
$service2->notify('09121234567', 'سفارش شما ارسال شد.');

// --- سناریوی اضافه: کانال تیم فنی در اسلک ---
$container3 = bootContainer(SlackNotifier::class);
$service3 = $container3->get(NotificationService::class);

echo PHP_EOL . 'سناریوی ۳ (کانال: Slack برای تیم فنی):' . PHP_EOL;
$service3->notify('#ops', 'موجودی انبار کم است.');

// --- تست دستی ۱: قطعه‌ی خرابِ تزریقی — بدون تماس با دنیای بیرون ---
echo PHP_EOL . str_repeat('-', 58) . PHP_EOL;
echo 'تست دستی ۱: شبیه‌سازی کانالِ خراب (بدون SMTP/SMS واقعی)' . PHP_EOL;
echo str_repeat('-', 58) . PHP_EOL;

$testContainer = bootContainer(FailingNotifier::class);
$testService = $testContainer->get(NotificationService::class);
$testService->notify('qa@example.com', 'تست سناریوی خطا.');
echo '✔ سرویس مسیر خطا را هم بدون هیچ زیرساختی پوشش داد — این یعنی تست‌پذیریِ DIP' . PHP_EOL;

// --- تست دستی ۲: نشتِ جزئیات به سرویس؟ نه، مرزِ قرارداد جلویش ایستاده ---
echo PHP_EOL . str_repeat('-', 58) . PHP_EOL;
echo 'تست دستی ۲: حلِ انتزاعِ بایندنشده باید خطای روشن بدهد' . PHP_EOL;
echo str_repeat('-', 58) . PHP_EOL;

try {
    $container2->get('SomeUnknownGateway');
} catch (InvalidArgumentException $e) {
    echo '✔ خطای شفاف در مرز: ' . $e->getMessage() . PHP_EOL;
}

echo PHP_EOL . str_repeat('=', 58) . PHP_EOL;
echo 'پایان — سطح‌بالا و سطح‌پایین هر دو فقط «قرارداد» را می‌شناسند.' . PHP_EOL;
