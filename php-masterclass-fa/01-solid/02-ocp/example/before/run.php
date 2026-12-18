<?php

declare(strict_types=1);

require_once __DIR__ . '/DiscountCalculator.php';

echo "=== دموی «قبل»: if/else بی‌پایان برای تخفیف ===" . PHP_EOL . PHP_EOL;

$calculator = new DiscountCalculator(eidSeason: true);
$price = 1_000_000.0;

foreach (['normal', 'student', 'vip', 'employee'] as $type) {
    echo sprintf(
        'قیمت %s برای «%s» می‌شود: %s تومان',
        number_format($price),
        $type,
        number_format($calculator->calculate($price, $type)),
    ) . PHP_EOL;
}

echo PHP_EOL;
echo 'مدیر محصول: «تخفیف تولد هم اضافه کنید» ← یعنی ویرایش DiscountCalculator،' . PHP_EOL;
echo 'تستِ مجدد همه‌ی حالت‌های قبلی و ریسک شکستن مسیرهای موجود. کدِ تست‌شده، باز شد!' . PHP_EOL;
