<?php

declare(strict_types=1);

// ✅ کد تمیز: همان دامنه‌ی فایل bad.php (محاسبه‌ی تخفیف سفارش‌ها) اما با اسم‌های حرفه‌ای.
// هیچ کامنتی لازم نیست تا بفهمید هر خط چه می‌کند — اسم‌ها خودشان توضیح می‌دهند.

// ✅ ثابت‌های نام‌دار به‌جای magic number: قابل‌جستجو (Ctrl+F) و خود-توضیح
final class PricingRules
{
    public const LOYALTY_DISCOUNT_RATE = 0.15;   // نرخ تخفیف مشتری وفادار
    public const BULK_DISCOUNT_THRESHOLD = 5;    // حداقل تعداد قلم برای تخفیف عمده
    public const BULK_DISCOUNT_RATE = 0.05;      // نرخ تخفیف خرید عمده
}

// ✅ به‌جای رشته/عدد جادویی، حالت‌های سفارش یک‌جا تعریف می‌شوند
final class OrderStatus
{
    public const DELIVERED = 'delivered';
    public const PENDING = 'pending';
}

// ✅ جنس بولی در نام: is/has/can می‌گوید مقدار برگشتی true/false است
function isEligibleForLoyaltyDiscount(array $order): bool
{
    return $order['status'] === OrderStatus::DELIVERED;
}

function hasBulkDiscount(int $itemCount): bool
{
    return $itemCount > PricingRules::BULK_DISCOUNT_THRESHOLD;
}

// ✅ فعل برای تابع: calculateX مشخص می‌کند مقدار برمی‌گرداند (Query) و چیزی را تغییر نمی‌دهد
function calculateLoyaltyDiscount(int $orderAmount): int
{
    return (int) round($orderAmount * PricingRules::LOYALTY_DISCOUNT_RATE);
}

function calculateBulkDiscount(int $orderAmount, int $itemCount): int
{
    if (!hasBulkDiscount($itemCount)) {
        return 0;
    }
    return (int) round($orderAmount * PricingRules::BULK_DISCOUNT_RATE);
}

// ✅ خروجی ساخت‌یافته با کلیدهای نام‌دار، به‌جای آرایه‌ی موقعیتی [0 => ..., 1 => ...]
function buildDiscountReport(array $orders): array
{
    $report = [];
    foreach ($orders as $order) {
        $loyaltyDiscount = isEligibleForLoyaltyDiscount($order)
            ? calculateLoyaltyDiscount($order['amount'])
            : 0;
        $bulkDiscount = calculateBulkDiscount($order['amount'], $order['itemCount']);
        $report[] = [
            'customerName'   => $order['customerName'],                 // ✅ قابل تلفظ و بی‌ابهام
            'orderAmount'    => $order['amount'],
            'loyaltyDiscount' => $loyaltyDiscount,
            'bulkDiscount'   => $bulkDiscount,
            'finalAmount'    => $order['amount'] - $loyaltyDiscount - $bulkDiscount,
        ];
    }
    return $report;
}

// ✅ نام تابع می‌گوید «چه‌چیز را» روی «چه‌کسی»: چاپ گزارش تخفیف
function printDiscountReport(array $discountReport): void
{
    echo "گزارش تخفیف سفارش‌ها:" . PHP_EOL;
    echo str_repeat('=', 52) . PHP_EOL;
    foreach ($discountReport as $row) {
        printf(
            "%s | مبلغ: %' 10d | تخفیف وفاداری: %' 5d | تخفیف عمده: %' 4d | قابل پرداخت: %' 10d%s",
            $row['customerName'],
            $row['orderAmount'],
            $row['loyaltyDiscount'],
            $row['bulkDiscount'],
            $row['finalAmount'],
            PHP_EOL
        );
    }
}

// ✅ داده‌ی نمونه با کلیدهای گویا
$orders = [
    ['customerName' => 'علی رضایی  ', 'amount' => 2_400_000, 'itemCount' => 2,  'status' => OrderStatus::DELIVERED],
    ['customerName' => 'مریم احمدی ', 'amount' => 9_800_000, 'itemCount' => 7,  'status' => OrderStatus::PENDING],
    ['customerName' => 'حسین کریمی ', 'amount' => 1_200_000, 'itemCount' => 12, 'status' => OrderStatus::DELIVERED],
];

$discountReport = buildDiscountReport($orders);
printDiscountReport($discountReport);

$totalSavings = array_sum(
    array_map(static fn (array $row): int => $row['loyaltyDiscount'] + $row['bulkDiscount'], $discountReport)
);
echo str_repeat('=', 52) . PHP_EOL;
echo "مجموع تخفیف اعمال‌شده: " . number_format($totalSavings) . " تومان" . PHP_EOL;
