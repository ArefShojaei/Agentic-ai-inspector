<?php

declare(strict_types=1);

require_once __DIR__ . '/Order.php';

echo "=== دموی «قبل»: کلاس همه‌کاره‌ی Order ===" . PHP_EOL . PHP_EOL;

// کد زیر «کار می‌کند» اما پنج دلیلِ مستقل برای تغییر در یک فایل جمع شده است
$order = new Order('ali@example.com');
$order->addItem('SKU-1', 'کتاب Clean Code', 850_000.0, 1);
$order->addItem('SKU-2', 'ماوس گیمینگ', 1_200_000.0, 2);

if (!$order->validate()) {
    $order->log('اعتبارسنجی شکست خورد');
    exit(1);
}

$orderId = $order->save();
echo $order->generateInvoice($orderId) . PHP_EOL;
$order->sendConfirmationEmail($orderId);
$order->log("پردازش سفارش #{$orderId} تمام شد");

echo PHP_EOL;
echo 'درد اصلی: برای تغییر فرمت فاکتور، سرور SMTP یا قواعد اعتبارسنجی،' . PHP_EOL;
echo 'همه‌ی به همین فایل واحد دست می‌برند — یعنی ریسک شکستن بخش‌های بی‌ربط.' . PHP_EOL;
