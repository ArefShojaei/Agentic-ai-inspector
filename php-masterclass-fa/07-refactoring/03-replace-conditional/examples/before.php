<?php

declare(strict_types=1);

// ─────────────────────────────────────────────────────────────
// کد «قبل»: واحد پردازش سفارش — سه شرطِ مشکل‌دار
// بوها:
//   switch روی «نوع مشتری»  → تکرارشونده و ضد-پلیمورفیسم
//   شرط تو-در-تو (۴ سطح)   → خواندن و تست‌کردنش کابوس است
//   عبارت شرطی پیچیده       → یک‌خطی که باید سه بار بخوانیش تا بفهمی
// ─────────────────────────────────────────────────────────────

function typeFa(string $t): string
{
    return match ($t) {
        'vip' => 'ویژه',
        'staff' => 'کارمند',
        default => 'عادی',
    };
}

// بوی: Switch Statements — روی «نوع» مشتری تصمیم می‌گیرد
function discountPercent(string $customerType): float
{
    switch ($customerType) {
        case 'vip':
            return 15.0;
        case 'staff':
            return 25.0;
        case 'regular':
            return 0.0;
        default:
            return 0.0;
    }
}

// بوی: Nested Conditional — چهار سطح if تو-در-تو
function shippingMethod(float $weight, bool $isExpress, bool $isFragile): string
{
    if ($weight > 0) {
        if ($isExpress) {
            if ($isFragile && $weight > 1000) {
                return 'ارسال سریع با بسته‌بندی ویژه';
            }
            return 'ارسال سریع';
        }
        if ($isFragile) {
            return 'ارسال معمولی با بسته‌بندی ویژه';
        }
        return 'ارسال معمولی';
    }
    return 'وزن نامعتبر';
}

// بوی: Complex Conditional — چه کسی علاقه دارد این را مرور کند؟
function heavyShippingFee(float $weight, bool $isExpress): float
{
    if (($weight > 5000 && !$isExpress) || ($isExpress && $weight > 2000)) {
        return 35000.0;
    }

    return 0.0;
}

// ─── اجرای برنامه ───
$orders = [
    ['customer' => 'سارا محمدی', 'type' => 'vip', 'amount' => 500000, 'weight' => 2400, 'express' => true, 'fragile' => true],
    ['customer' => 'امیر رضایی', 'type' => 'regular', 'amount' => 120000, 'weight' => 8000, 'express' => false, 'fragile' => false],
    ['customer' => 'نگار کریمی', 'type' => 'staff', 'amount' => 300000, 'weight' => 500, 'express' => false, 'fragile' => true],
];

foreach ($orders as $o) {
    $percent = discountPercent($o['type']);
    $discount = $o['amount'] * $percent / 100;
    $final = $o['amount'] - $discount;
    $fee = heavyShippingFee($o['weight'], $o['express']);

    echo sprintf("%s (%s):\n", $o['customer'], typeFa($o['type']));
    echo sprintf(
        "  تخفیف %s٪ یعنی %s تومان؛ مبلغ نهایی: %s تومان\n",
        number_format($percent, 0),
        number_format($discount, 0, '.', '،'),
        number_format($final, 0, '.', '،')
    );
    echo sprintf(
        "  ارسال: %s | هزینه‌ی حمل سنگین: %s تومان\n",
        shippingMethod($o['weight'], $o['express'], $o['fragile']),
        number_format($fee, 0, '.', '،')
    );
    echo "\n";
}
