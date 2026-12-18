<?php

declare(strict_types=1);

// ─────────────────────────────────────────────────────────────
// کد «بد»: گزارش فروش کتاب‌فروشی آنلاین
// این فایل عمداً چند بوی کد را هم‌زمان دارد:
//   ۱) Long Method          → renderSalesReport بیش از ۶۰ خط است
//   ۲) Magic Numbers        → 0.09 و 0.15 و 200000 بدون توضیح
//   ۳) Primitive Obsession  → سفارش و مشتری و آیتم، همه آرایه‌ی خام‌اند
//   ۴) Duplicate Code       → قالب‌بندی خط‌ها دوبار کپی شده
//   ۵) Long Parameter List  → تابع formatLine با ۸ پارامتر
//   ۶) Data Clumps           → (name, type) همیشه جفت‌جفت پارامتر می‌شوند
//   ۷) Comments             → کامنت‌هایی که کدِ بد را «توضیح» می‌دهند
// ─────────────────────────────────────────────────────────────

// بوی: Primitive Obsession — سفارش‌ها آرایه‌ی تو-در-توی بی‌نام‌اند
$orders = [
    ['name' => 'سارا محمدی', 'type' => 'vip', 'items' => [
        ['title' => 'مردی به نام اُو', 'qty' => 2, 'price' => 85000],
        ['title' => 'خوکداری و پرورش آن', 'qty' => 1, 'price' => 120000],
    ]],
    ['name' => 'امیر رضایی', 'type' => 'regular', 'items' => [
        ['title' => 'بوف کور', 'qty' => 1, 'price' => 95000],
    ]],
    ['name' => 'نگار کریمی', 'type' => 'vip', 'items' => [
        ['title' => 'صد سال تنهایی', 'qty' => 3, 'price' => 150000],
    ]],
    ['name' => 'حسین قاسمی', 'type' => 'staff', 'items' => [
        ['title' => 'مسخ', 'qty' => 1, 'price' => 70000],
    ]],
    ['name' => 'رضا توکلی', 'type' => 'regular', 'items' => [
        ['title' => 'کلیدر', 'qty' => 2, 'price' => 180000],
        ['title' => 'سووشون', 'qty' => 2, 'price' => 110000],
    ]],
];

// بوی: Long Method — یک تابع که همه‌چیز را انجام می‌دهد
function renderSalesReport(array $orders): string
{
    $out = "گزارش فروش کتاب‌فروشی\n";
    $out .= str_repeat('―', 44) . "\n";
    $grandTotal = 0;
    $totalDiscount = 0;

    foreach ($orders as $o) {
        // محاسبه جمع خام سفارش
        $sub = 0;
        foreach ($o['items'] as $it) {
            $sub += $it['qty'] * $it['price'];
        }

        // بوی: Magic Number + منطق تخفیف گم‌شده وسط متد
        $disc = 0;
        if ($o['type'] === 'vip') {
            $disc = $sub * 0.15;
        } elseif ($o['type'] === 'staff') {
            $disc = $sub * 0.25;
        } elseif ($o['type'] === 'regular' && $sub > 400000) {
            $disc = $sub * 0.05;
        }

        // مالیات ۹٪ روی مبلغ بعد از تخفیف
        $taxable = $sub - $disc;
        $tax = $taxable * 0.09;
        $final = $taxable + $tax;
        $grandTotal += $final;
        $totalDiscount += $disc;

        // بوی: Long Parameter List — ۸ پارامتر!
        $out .= formatLine($o['name'], $o['type'], $sub, $disc, $tax, $final, 'تومان', true);

        // بوی: Duplicate Code — قالب‌بندیِ آیتم‌ها تقریباً همانِ بالا است
        foreach ($o['items'] as $it) {
            $lineTotal = $it['qty'] * $it['price'];
            $out .= sprintf("  - %s × %d = %s تومان\n", $it['title'], $it['qty'], number_format($lineTotal, 0, '.', '،'));
        }
    }

    // جمع کل و میانگین
    $out .= str_repeat('―', 44) . "\n";
    $count = count($orders);
    $avg = $count > 0 ? $grandTotal / $count : 0;
    $out .= sprintf("جمع فروش نهایی: %s تومان\n", number_format($grandTotal, 0, '.', '،'));
    $out .= sprintf("جمع تخفیف‌ها: %s تومان\n", number_format($totalDiscount, 0, '.', '،'));
    $out .= sprintf("میانگین هر سفارش: %s تومان\n", number_format($avg, 0, '.', '،'));

    return $out;
}

// بوی: Long Parameter List — چه کسی این ترتیب را به خاطر می‌سپارد؟
function formatLine(
    string $name,
    string $type,
    float $sub,
    float $disc,
    float $tax,
    float $final,
    string $currency,
    bool $showType
): string {
    // کامنت‌های بی‌خاصیت — کد باید خودش این را بگوید
    // اینجا نوع مشتری را به فارسی می‌گذاریم
    $typeFa = match ($type) {
        'vip' => 'ویژه',
        'staff' => 'کارمند',
        'regular' => 'عادی',
        default => 'نامشخص',
    };
    $label = $showType ? sprintf('%s (%s)', $name, $typeFa) : $name;
    // اینجا مبلغ را جدا می‌کنیم
    $finalStr = number_format($final, 0, '.', '،');
    // اینجا برمی‌گردانیم
    return sprintf("%s: %s %s\n", $label, $finalStr, $currency);
}

// ─── اجرای برنامه ───
echo renderSalesReport($orders);
