<?php

declare(strict_types=1);

// ─────────────────────────────────────────────────────────────
// کد «بعد»: همان خروجی، بدون شرط‌های مشکل‌دار
// درمان‌ها:
//   Replace Conditional with Polymorphism → استراتژی‌های تخفیف
//   Replace Nested Conditional with Guard Clauses → return زودهنگام
//   Decompose Conditional → متدهای باخبرکننده‌ی نام
// ─────────────────────────────────────────────────────────────

enum CustomerType: string
{
    case Vip = 'vip';
    case Staff = 'staff';
    case Regular = 'regular';

    public function label(): string
    {
        return match ($this) {
            self::Vip => 'ویژه',
            self::Staff => 'کارمند',
            self::Regular => 'عادی',
        };
    }
}

// ─── Replace Conditional with Polymorphism ───
// هر نوع مشتری، استراتژیِ تخفیفِ خودش را دارد؛ switch حذف شد

interface DiscountStrategy
{
    /** درصد تخفیف این نوع مشتری */
    public function percent(): float;
}

final class VipDiscount implements DiscountStrategy
{
    public function percent(): float
    {
        return 15.0;
    }
}

final class StaffDiscount implements DiscountStrategy
{
    public function percent(): float
    {
        return 25.0;
    }
}

final class RegularDiscount implements DiscountStrategy
{
    public function percent(): float
    {
        return 0.0;
    }
}

final class DiscountCatalog
{
    /** @param array<string, DiscountStrategy> $strategies */
    public function __construct(private readonly array $strategies)
    {
    }

    public static function default(): self
    {
        return new self([
            'vip' => new VipDiscount(),
            'staff' => new StaffDiscount(),
            'regular' => new RegularDiscount(),
        ]);
    }

    public function for(string $customerType): DiscountStrategy
    {
        return $this->strategies[$customerType] ?? new RegularDiscount();
    }
}

// ─── Replace Nested Conditional with Guard Clauses ───
// حالت‌های خاص اول رد می‌شوند؛ بدنه‌ی اصلی صاف و بی‌فرورفتگی می‌ماند
function shippingMethod(float $weight, bool $isExpress, bool $isFragile): string
{
    if ($weight <= 0) {
        return 'وزن نامعتبر';
    }
    if (!$isExpress) {
        return $isFragile ? 'ارسال معمولی با بسته‌بندی ویژه' : 'ارسال معمولی';
    }

    return ($isFragile && $weight > 1000)
        ? 'ارسال سریع با بسته‌بندی ویژه'
        : 'ارسال سریع';
}

// ─── Decompose Conditional ───
// عبارت پیچیده شد دو متد با نامِ خود-توضیح‌گر
function isHeavyForStandardShipping(float $weight): bool
{
    return $weight > 5000;
}

function isHeavyForExpressShipping(float $weight): bool
{
    return $weight > 2000;
}

function heavyShippingFee(float $weight, bool $isExpress): float
{
    $isHeavy = $isExpress
        ? isHeavyForExpressShipping($weight)
        : isHeavyForStandardShipping($weight);

    return $isHeavy ? 35000.0 : 0.0;
}

// ─── اجرای برنامه: همان داده‌ها ───
$catalog = DiscountCatalog::default();

$orders = [
    ['customer' => 'سارا محمدی', 'type' => CustomerType::Vip, 'amount' => 500000, 'weight' => 2400, 'express' => true, 'fragile' => true],
    ['customer' => 'امیر رضایی', 'type' => CustomerType::Regular, 'amount' => 120000, 'weight' => 8000, 'express' => false, 'fragile' => false],
    ['customer' => 'نگار کریمی', 'type' => CustomerType::Staff, 'amount' => 300000, 'weight' => 500, 'express' => false, 'fragile' => true],
];

foreach ($orders as $o) {
    $percent = $catalog->for($o['type']->value)->percent();
    $discount = $o['amount'] * $percent / 100;
    $final = $o['amount'] - $discount;
    $fee = heavyShippingFee($o['weight'], $o['express']);

    echo sprintf("%s (%s):\n", $o['customer'], $o['type']->label());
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
