<?php

declare(strict_types=1);

// ─────────────────────────────────────────────────────────────
// کد «قبل»: محاسبه‌ی قیمت نهایی سفارش کتاب
// بوها:
//   Long Method        → printOrderSummary همه‌ی ۶ مرحله را خودش انجام می‌دهد
//   Long Parameter List → ۸ پارامتر پشت سر هم
//   کامنت‌های بخش‌بندی → «مرحله ۱»، «مرحله ۲»... یعنی جای متد خالی است
//   عبارات بی‌نام      → $taxable - چه چیزی؟
// ─────────────────────────────────────────────────────────────

function printOrderSummary(
    string $customerName,
    array $items,
    float $taxRate,
    bool $couponApplied,
    float $couponPercent,
    string $couponCode,
    float $shippingFlat,
    float $freeShippingThreshold
): void {
    // مرحله ۱: جمع اقلام سفارش
    $subtotal = 0;
    foreach ($items as $it) {
        $subtotal += $it['qty'] * $it['price'];
    }

    // مرحله ۲: تخفیف کوپن (اگر اعمال شده باشد)
    $discount = 0;
    if ($couponApplied) {
        $discount = $subtotal * $couponPercent / 100;
    }

    // مرحله ۳: مالیات روی مبلغِ بعد از تخفیف
    $taxable = $subtotal - $discount;
    $tax = $taxable * $taxRate;

    // مرحله ۴: هزینه‌ی ارسال — سفارش‌های بالای آستانه، رایگان
    $shipping = $subtotal >= $freeShippingThreshold ? 0 : $shippingFlat;

    // مرحله ۵: جمع نهایی + امتیاز باشگاه مشتریان
    $final = $taxable + $tax;
    $payable = $final + $shipping;
    $points = (int) floor($payable / 50000);

    // مرحله ۶: چاپ خلاصه
    echo "خلاصه‌ی سفارش {$customerName}\n";
    echo str_repeat('=', 34) . "\n";
    echo sprintf("مجموع اقلام: %s تومان\n", number_format($subtotal, 0, '.', '،'));
    if ($couponApplied) {
        echo sprintf("تخفیف (کوپن %s): %s تومان\n", $couponCode, number_format($discount, 0, '.', '،'));
    }
    echo sprintf("مالیات: %s تومان\n", number_format($tax, 0, '.', '،'));
    echo sprintf("هزینه‌ی ارسال: %s تومان\n", number_format($shipping, 0, '.', '،'));
    echo str_repeat('-', 34) . "\n";
    echo sprintf("قابل پرداخت: %s تومان\n", number_format($payable, 0, '.', '،'));
    echo sprintf("امتیاز باشگاه مشتریان: %d امتیاز\n", $points);
    echo "\n";
}

// ─── اجرای برنامه ───
printOrderSummary('مریم احمدی', [
    ['title' => 'مردی به نام او', 'qty' => 2, 'price' => 85000],
    ['title' => 'خوکداری و پرورش آن', 'qty' => 1, 'price' => 120000],
], 0.09, true, 10.0, 'KHORDAD10', 45000, 400000);

printOrderSummary('رضا توکلی', [
    ['title' => 'بوف کور', 'qty' => 1, 'price' => 95000],
], 0.09, false, 0.0, '', 45000, 400000);
