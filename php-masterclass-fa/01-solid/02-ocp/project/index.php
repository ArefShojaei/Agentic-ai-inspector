<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: موتور محاسبه‌ی هزینه‌ی ارسال (مستقر بر OCP)
 * اجرا:  php project/index.php
 */

require_once __DIR__ . '/src/Shipment.php';
require_once __DIR__ . '/src/ShippingMethod.php';
require_once __DIR__ . '/src/PishtazPost.php';
require_once __DIR__ . '/src/TipaxExpress.php';
require_once __DIR__ . '/src/MotorCourier.php';
require_once __DIR__ . '/src/InternationalShipping.php';
require_once __DIR__ . '/src/ShippingCostCalculator.php';

echo str_repeat('=', 58) . PHP_EOL;
echo '  موتور محاسبه‌ی هزینه‌ی ارسال — پروژه‌ی اصل باز/بسته' . PHP_EOL;
echo str_repeat('=', 58) . PHP_EOL . PHP_EOL;

// --- وضعیت اول: چهار روش ارسال ---
$calculator = new ShippingCostCalculator([
    new PishtazPost(),
    new TipaxExpress(),
    new MotorCourier(),
    new InternationalShipping(),
]);

echo '--- مرسوله‌ی داخل شهر (۱۰ کیلومتر) ---' . PHP_EOL;
echo $calculator->compare(new Shipment(weightKg: 2.0, distanceKm: 10.0)) . PHP_EOL;

echo PHP_EOL . '--- مرسوله‌ی بین‌شهری (۴۵۰ کیلومتر، با بیمه) ---' . PHP_EOL;
echo $calculator->compare(new Shipment(weightKg: 3.5, distanceKm: 450.0, declaredValue: 12_000_000.0)) . PHP_EOL;

// --- روش جدید: فقط با یک فایل جدید (src/DroneDelivery.php) ---
echo PHP_EOL . str_repeat('-', 58) . PHP_EOL;
echo 'شرکت بزرگ شد: روش «پهپاد» اضافه می‌شود — بدون ویرایش هیچ کلاس قبلی' . PHP_EOL;
echo str_repeat('-', 58) . PHP_EOL;

require_once __DIR__ . '/src/DroneDelivery.php';
$calculatorWithDrone = new ShippingCostCalculator([
    ...$calculator->methods(),
    new DroneDelivery(),
]);

echo $calculatorWithDrone->compare(new Shipment(weightKg: 2.0, distanceKm: 10.0)) . PHP_EOL;
echo PHP_EOL . 'تنها تغییر سیستم: یک فایل جدید + ثبت آن در نقطه‌ی ترکیب (index.php).' . PHP_EOL;

// --- تست دستی ۱: داده‌ی نامعتبر باید همان لحظه‌ی ساخت رد شود ---
echo PHP_EOL . str_repeat('-', 58) . PHP_EOL;
echo 'تست دستی ۱: شبیه‌سازی داده‌ی نامعتبر (وزن صفر)' . PHP_EOL;
echo str_repeat('-', 58) . PHP_EOL;

try {
    new Shipment(weightKg: 0.0, distanceKm: 5.0);
    echo '✘ نباید به اینجا می‌رسید!' . PHP_EOL;
} catch (InvalidArgumentException $e) {
    echo '✔ رد شد: ' . $e->getMessage() . PHP_EOL;
}

// --- تست دستی ۲: قاعده‌ی دامنه‌ی پیک موتوری باید پیام روشنی بدهد ---
echo PHP_EOL . str_repeat('-', 58) . PHP_EOL;
echo 'تست دستی ۲: پیک موتوری برای مسافت برون‌شهری' . PHP_EOL;
echo str_repeat('-', 58) . PHP_EOL;

try {
    (new MotorCourier())->calculateCost(new Shipment(weightKg: 1.0, distanceKm: 120.0));
    echo '✘ نباید به اینجا می‌رسید!' . PHP_EOL;
} catch (DomainException $e) {
    echo '✔ رد شد: ' . $e->getMessage() . PHP_EOL;
}

echo PHP_EOL . str_repeat('=', 58) . PHP_EOL;
echo 'پایان — افزودن روشِ نُهُم این موتور هم فقط یک فایل است.' . PHP_EOL;
