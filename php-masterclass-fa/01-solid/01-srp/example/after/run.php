<?php

declare(strict_types=1);

require_once __DIR__ . '/Order.php';
require_once __DIR__ . '/OrderValidator.php';
require_once __DIR__ . '/OrderRepository.php';
require_once __DIR__ . '/InvoiceGenerator.php';
require_once __DIR__ . '/Mailer.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/OrderProcessor.php';

echo "=== دموی «بعد»: هر مسئولیت، یک کلاس جدا ===" . PHP_EOL . PHP_EOL;

// قطعه‌های تخصصی یک‌بار ساخته می‌شوند و ترکیب می‌شوند
$processor = new OrderProcessor(
    validator: new OrderValidator(),
    repository: new OrderRepository(),
    invoiceGenerator: new InvoiceGenerator(),
    mailer: new Mailer(),
    logger: new Logger(),
);

echo '--- سفارش معتبر ---' . PHP_EOL;
$goodOrder = new Order('ali@example.com');
$goodOrder->addItem('SKU-1', 'کتاب Clean Code', 850_000.0, 1);
$goodOrder->addItem('SKU-2', 'ماوس گیمینگ', 1_200_000.0, 2);
$processor->process($goodOrder);

echo PHP_EOL . '--- سفارش نامعتبر (شبیه‌سازی خطا) ---' . PHP_EOL;
$badOrder = new Order('ایمیل-نامعتبر');
$badOrder->addItem('SKU-3', 'کیبورد مکانیکی', -5_000.0, 1);
$processor->process($badOrder);

echo PHP_EOL;
echo 'نتیجه: تغییر قواعد اعتبارسنجی فقط OrderValidator را می‌لرزاند؛' . PHP_EOL;
echo 'تغییر فرمت فاکتور فقط InvoiceGenerator را — بقیه‌ی کلاس‌ها بی‌خبر و بی‌آسیب می‌مانند.' . PHP_EOL;
