<?php

declare(strict_types=1);

require_once __DIR__ . '/DiscountStrategy.php';
require_once __DIR__ . '/VipDiscount.php';
require_once __DIR__ . '/EmployeeDiscount.php';
require_once __DIR__ . '/StudentDiscount.php';
require_once __DIR__ . '/BlackFridayDiscount.php';
require_once __DIR__ . '/PriceCalculator.php';

echo "=== دموی «بعد»: هر تخفیف، یک استراتژی ===" . PHP_EOL . PHP_EOL;

$price = 1_000_000.0;

// لیست استراتژی‌ها در «نقطه‌ی ترکیب» (این فایل) جمع می‌شود
$strategies = [
    new VipDiscount(),
    new EmployeeDiscount(),
    new StudentDiscount(),
    new BlackFridayDiscount(),
];

foreach ($strategies as $strategy) {
    echo (new PriceCalculator($strategy))->describe($price) . PHP_EOL;
}

echo PHP_EOL . '--- مدیر محصول: «تخفیف تولد» را می‌خواهم! ---' . PHP_EOL;

// استراتژی جدید = فقط یک فایل جدید (BirthdayDiscount.php)
// + ثبت آن در همین نقطه‌ی ترکیب. هیچ کلاس قبلی تغییر نکرد.
require_once __DIR__ . '/BirthdayDiscount.php';
$strategies[] = new BirthdayDiscount();

foreach ($strategies as $strategy) {
    echo (new PriceCalculator($strategy))->describe($price) . PHP_EOL;
}

echo PHP_EOL;
echo 'نتیجه: PriceCalculator و همه‌ی استراتژی‌های قبلی دست‌نخورده ماندند؛' . PHP_EOL;
echo 'تست‌های قبلی معتبرند و خطر regression صفر است. این یعنی OCP.' . PHP_EOL;
