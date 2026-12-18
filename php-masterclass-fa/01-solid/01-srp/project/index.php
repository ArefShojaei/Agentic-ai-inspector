<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: سیستم مدیریت سفارش فروشگاه آنلاین (مستقر روی SRP)
 * اجرا:  php project/index.php
 */

require_once __DIR__ . '/src/PaymentMethod.php';
require_once __DIR__ . '/src/Order.php';
require_once __DIR__ . '/src/OrderValidator.php';
require_once __DIR__ . '/src/OrderRepository.php';
require_once __DIR__ . '/src/InvoiceGenerator.php';
require_once __DIR__ . '/src/Mailer.php';
require_once __DIR__ . '/src/Logger.php';
require_once __DIR__ . '/src/OrderService.php';

/**
 * نسخه‌ی «شبکه قطع» برای تست دستی: بدون ویرایش کلاس اصلی،
 * فقط با جایگزینی یک قطعه، مسیر خطا را شبیه‌سازی می‌کنیم — این یعنی تست‌پذیری.
 */
final class OfflineMailer extends Mailer
{
    public function send(string $to, string $subject, string $body): bool
    {
        echo "  [Mailer] خطای شبکه: ارسال به {$to} ممکن نیست" . PHP_EOL;
        return false;
    }
}

/** سازنده‌ی سرویس؛ قطعه‌ها را ترکیب می‌کند (ترکیب، نه منطق) */
function buildService(?Mailer $mailer = null, ?OrderRepository $repository = null): OrderService
{
    return new OrderService(
        validator: new OrderValidator(),
        repository: $repository ?? new OrderRepository(),
        invoiceGenerator: new InvoiceGenerator(),
        mailer: $mailer ?? new Mailer(),
        logger: new Logger(),
    );
}

/** ساخت یک سبد خرید نمونه */
function sampleBasket(Order $order): void
{
    $order->addItem('BK-01', 'کتاب Clean Code', 850_000.0, 1);
    $order->addItem('MS-02', 'ماوس گیمینگ', 1_200_000.0, 2);
}

echo str_repeat('=', 58) . PHP_EOL;
echo '  سیستم مدیریت سفارش فروشگاه آنلاین — پروژه‌ی اصل مسئولیت واحد' . PHP_EOL;
echo str_repeat('=', 58) . PHP_EOL . PHP_EOL;

$sharedRepository = new OrderRepository();
$service = buildService(repository: $sharedRepository);

// --- سناریوهای اصلی: سه سفارش با سه روش پرداخت ---
$order1 = new Order('ORD-1401', 'ali@example.com', PaymentMethod::OnlineGateway);
sampleBasket($order1);
$service->place($order1);

echo PHP_EOL;
$order2 = new Order('ORD-1402', 'sara@example.com', PaymentMethod::CashOnDelivery);
$order2->addItem('HP-03', 'هدفون بی‌سیم', 2_750_000.0, 1);
$service->place($order2);

echo PHP_EOL;
$order3 = new Order('ORD-1403', 'reza@example.com', PaymentMethod::CardToCard);
$order3->addItem('KB-04', 'کیبورد مکانیکی', 3_400_000.0, 1);
$service->place($order3);

// --- نمایش یک فاکتور به‌عنوان نمونه خروجی InvoiceGenerator ---
echo PHP_EOL . 'نمونه فاکتور صادرشده:' . PHP_EOL;
echo (new InvoiceGenerator())->generate($order1, 1001) . PHP_EOL;

// --- تست دستی ۱: سفارش نامعتبر — اعتبارسنجی باید جلوی ثبت را بگیرد ---
echo PHP_EOL . str_repeat('-', 58) . PHP_EOL;
echo 'تست دستی ۱: شبیه‌سازی سفارش نامعتبر' . PHP_EOL;
echo str_repeat('-', 58) . PHP_EOL;

$invalidOrder = new Order('ORD-1404', 'ایمیل-خراب', PaymentMethod::OnlineGateway);
$invalidOrder->addItem('XX-99', 'آیتم تستی', -10_000.0, 1);
$result = $service->place($invalidOrder);
echo $result === null
    ? '✔ قبول نشد و چیزی ذخیره نشد (خروجی place = null)' . PHP_EOL
    : '✘ نباید ذخیره می‌شد!' . PHP_EOL;

// --- تست دستی ۲: قطع شبکه — سفارش ذخیره می‌ماند، ایمیل نمی‌رود ---
echo PHP_EOL . str_repeat('-', 58) . PHP_EOL;
echo 'تست دستی ۲: شبیه‌سازی قطع سرویس ایمیل' . PHP_EOL;
echo str_repeat('-', 58) . PHP_EOL;

$offlineService = buildService(mailer: new OfflineMailer(), repository: $sharedRepository);
$order4 = new Order('ORD-1405', 'mina@example.com', PaymentMethod::OnlineGateway);
$order4->addItem('MK-05', 'مانیتور ۲۷ اینچ', 18_500_000.0, 1);
$offlineService->place($order4);
echo '✔ همان سرویس با یک قطعه‌ی جایگزین، مسیر خطا را هم پوشش داد' . PHP_EOL;

echo PHP_EOL . str_repeat('=', 58) . PHP_EOL;
echo 'پایان — هر تغییر قاعده فقط یک کلاس را می‌لرزاند، نه کل سیستم را.' . PHP_EOL;
