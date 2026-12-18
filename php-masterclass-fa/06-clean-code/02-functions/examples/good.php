<?php

declare(strict_types=1);

// ✅ کد تمیز: همان فرایند bad.php (ثبت سفارش) اما تفکیک‌شده به توابع کوچک تک‌کار.
// هر تابع: یک کار، یک سطح انتزاع، حداکثر سه ورودی، خروجی یکدست، بدون side-effect پنهان.

// ✅ قواعد کسب‌وکار به‌جای magic number، یک‌جا و قابل جستجو
final class OrderRules
{
    public const GIFT_WRAP_FEE = 50_000;
    public const MAX_DISCOUNT = 2_000_000;
    public const TAX_BRACKET_THRESHOLD = 10_000_000;
    public const TAX_BRACKET_RATE = 0.09;
    public const TAX_TOP_THRESHOLD = 30_000_000;
    public const TAX_TOP_RATE = 0.04;
}

// ✅ آرگومان‌های وابسته در یک object جمع شده‌اند؛ توابع دیگر ۸ پارامتر نمی‌گیرند
final class OrderRequest
{
    /** @param array<int, array{sku: string, qty: int, price: int}> $items */
    public function __construct(
        public readonly string $customerEmail,
        public readonly array $items,
        public readonly float $discountRate = 0.0,
        public readonly bool $sendEmail = true,
    ) {
    }
}

// ✅ نتیجه‌ی موفق/ناموفق با یک شکلِ ثابت — نه عدد، نه رشته‌ی خطا، نه آرایه‌ی دوگانه
final class OrderResult
{
    private function __construct(
        public readonly bool $accepted,
        public readonly int $netAmount,
        public readonly string $message,
    ) {
    }

    public static function accepted(int $netAmount): self
    {
        return new self(true, $netAmount, 'سفارش با موفقیت ثبت شد');
    }

    public static function rejected(string $reason): self
    {
        return new self(false, 0, $reason);
    }
}

// ✅ سطح انتزاع پایین: محاسبات خالص (Query) — ورودی مشخص، خروجی مشخص، بدون تاثیر جانبی
function calculateItemsTotal(array $items): int
{
    $total = 0;
    foreach ($items as $item) {
        $total += $item['price'] * $item['qty'];
    }
    return $total;
}

function applyGiftWrapFee(string $sku, int $total): int
{
    if ($sku !== 'GIFT') {
        return $total;
    }
    return $total - OrderRules::GIFT_WRAP_FEE;
}

function calculateDiscount(int $itemsTotal, float $discountRate): int
{
    $discount = (int) round($itemsTotal * $discountRate);
    return min($discount, OrderRules::MAX_DISCOUNT);
}

function calculateTax(int $taxableAmount): int
{
    $tax = 0;
    if ($taxableAmount > OrderRules::TAX_BRACKET_THRESHOLD) {
        $tax = (int) round(($taxableAmount - OrderRules::TAX_BRACKET_THRESHOLD) * OrderRules::TAX_BRACKET_RATE);
    }
    if ($taxableAmount > OrderRules::TAX_TOP_THRESHOLD) {
        $tax += (int) round(($taxableAmount - OrderRules::TAX_TOP_THRESHOLD) * OrderRules::TAX_TOP_RATE);
    }
    return $tax;
}

// ✅ گارد-کلاز: خطا را زود برگردان، بدنه را تورفتگی نده
function validateOrderRequest(OrderRequest $request): ?string
{
    if ($request->customerEmail === '') {
        return 'ایمیل مشتری خالی است';
    }
    if ($request->items === []) {
        return 'سبد سفارش خالی است';
    }
    return null; // null یعنی «خطایی نیست» — قرارداد کوچک و روشن
}

// ✅ سطح انتزاع میانی: هماهنگی محاسبات؛ بدنه‌اش فقط اسامیِ مرحله‌ها را می‌خواند
function calculateNetAmount(OrderRequest $request): int
{
    $itemsTotal = calculateItemsTotal($request->items);
    $discount = calculateDiscount($itemsTotal, $request->discountRate);
    $taxableAmount = $itemsTotal - $discount;
    return $taxableAmount - calculateTax($taxableAmount);
}

// ✅ Command: ثبت سفارش — خروجی همیشه OrderResult است، هر مسیری که بگیرد
function submitOrder(OrderRequest $request, array &$orderStore): OrderResult
{
    $validationError = validateOrderRequest($request);
    if ($validationError !== null) {
        return OrderResult::rejected($validationError);      // ✅ بدون -1 و ERR_INPUT
    }
    $netAmount = calculateNetAmount($request);
    $orderStore[] = ['customerEmail' => $request->customerEmail, 'netAmount' => $netAmount];
    return OrderResult::accepted($netAmount);
}

// ✅ نمایش ایمیل فقط یک انتخابِ نمایشی است و از منطق جداست (قابل حذف بدون شکستن محاسبات)
function describeEmailPreview(OrderRequest $request, OrderResult $result): string
{
    if (!$result->accepted || !$request->sendEmail) {
        return 'ایمیلی ارسال نمی‌شود';
    }
    return sprintf('ایمیل به %s: مبلغ قابل پرداخت %s تومان', $request->customerEmail, number_format($result->netAmount));
}

// ✅ اجرای سناریو
$orderStore = [];

$validOrder = new OrderRequest(
    customerEmail: 'ali@example.com',
    items: [['sku' => 'A1', 'qty' => 2, 'price' => 8_000_000]],
    discountRate: 0.1,
);
$validResult = submitOrder($validOrder, $orderStore);
echo "سفارش معتبر → " . ($validResult->accepted ? "پذیرفته شد" : "رد شد: {$validResult->message}") . PHP_EOL;
echo "  مبلغ نهایی: " . number_format($validResult->netAmount) . " تومان" . PHP_EOL;
echo "  " . describeEmailPreview($validOrder, $validResult) . PHP_EOL;

$emptyOrder = new OrderRequest(customerEmail: 'maryam@example.com', items: []);
$emptyResult = submitOrder($emptyOrder, $orderStore);
echo "سبد خالی → " . ($emptyResult->accepted ? 'پذیرفته شد' : "رد شد: {$emptyResult->message}") . PHP_EOL;

echo "تعداد سفارش‌های ثبت‌شده در مخزن: " . count($orderStore) . PHP_EOL;
