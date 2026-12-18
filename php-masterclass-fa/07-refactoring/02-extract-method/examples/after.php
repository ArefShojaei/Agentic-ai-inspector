<?php

declare(strict_types=1);

// ─────────────────────────────────────────────────────────────
// کد «بعد»: همان خروجی، ساختارِ تازه
// درمان‌ها:
//   Introduce Parameter Object → OrderPricingInput به‌جای ۸ پارامتر
//   Extract Class (خرد)         → Coupon به‌جای سه پارامترِ جفت‌وجفت
//   Extract Method             → subtotal / discount / taxAmount / ...
//   Extract Variable           → $taxableBase به‌جای عبارتِ بی‌نام
// ─────────────────────────────────────────────────────────────

/** کوپن تخفیف — نبودنش با null نشان داده می‌شود، نه با bool جدامعناصری */
final class Coupon
{
    public function __construct(
        public readonly string $code,
        public readonly float $percent,
    ) {
    }
}

/** پارامترهای قیمتی سفارش، یک‌جا و با نام — Introduce Parameter Object */
final class OrderPricingInput
{
    /** @param list<array{title: string, qty: int, price: int}> $items */
    public function __construct(
        public readonly array $items,
        public readonly float $taxRate,
        public readonly ?Coupon $coupon,
        public readonly int $shippingFlat,
        public readonly int $freeShippingThreshold,
    ) {
    }
}

final class OrderPricer
{
    private const POINTS_PER = 50000;

    public function __construct(private readonly OrderPricingInput $input)
    {
    }

    /** جمع خام اقلام: قیمت × تعداد */
    private function subtotal(): int
    {
        $subtotal = 0;
        foreach ($this->input->items as $item) {
            $subtotal += $item['qty'] * $item['price'];
        }

        return $subtotal;
    }

    /** تخفیف کوپن — کوپنی نبود، صفر */
    private function discount(): float
    {
        $coupon = $this->input->coupon;
        if ($coupon === null) {
            return 0;
        }

        return $this->subtotal() * $coupon->percent / 100;
    }

    /** مبلغِ مشمول مالیات (Extract Variable: حالا اسم دارد!) */
    private function taxableBase(): float
    {
        return $this->subtotal() - $this->discount();
    }

    private function taxAmount(): float
    {
        return $this->taxableBase() * $this->input->taxRate;
    }

    /** ارسالِ بالای آستانه رایگان است */
    private function shippingCost(): int
    {
        return $this->subtotal() >= $this->input->freeShippingThreshold
            ? 0
            : $this->input->shippingFlat;
    }

    private function payable(): float
    {
        return $this->taxableBase() + $this->taxAmount() + $this->shippingCost();
    }

    /** هر ۵۰ هزار تومان خرید، یک امتیاز */
    private function loyaltyPoints(): int
    {
        return (int) floor($this->payable() / self::POINTS_PER);
    }

    public function summaryLines(string $customerName): array
    {
        $lines = ["خلاصه‌ی سفارش {$customerName}"];
        $lines[] = str_repeat('=', 34);
        $lines[] = sprintf('مجموع اقلام: %s تومان', $this->money($this->subtotal()));
        if ($this->input->coupon !== null) {
            $lines[] = sprintf(
                'تخفیف (کوپن %s): %s تومان',
                $this->input->coupon->code,
                $this->money($this->discount())
            );
        }
        $lines[] = sprintf('مالیات: %s تومان', $this->money($this->taxAmount()));
        $lines[] = sprintf('هزینه‌ی ارسال: %s تومان', $this->money($this->shippingCost()));
        $lines[] = str_repeat('-', 34);
        $lines[] = sprintf('قابل پرداخت: %s تومان', $this->money($this->payable()));
        $lines[] = sprintf('امتیاز باشگاه مشتریان: %d امتیاز', $this->loyaltyPoints());

        return $lines;
    }

    private function money(float $amount): string
    {
        return number_format($amount, 0, '.', '،');
    }
}

// ─── اجرای برنامه: همان دو سفارش، این‌بار با ساختار تازه ───

$pricer = new OrderPricer(new OrderPricingInput(
    items: [
        ['title' => 'مردی به نام او', 'qty' => 2, 'price' => 85000],
        ['title' => 'خوکداری و پرورش آن', 'qty' => 1, 'price' => 120000],
    ],
    taxRate: 0.09,
    coupon: new Coupon('KHORDAD10', 10.0),
    shippingFlat: 45000,
    freeShippingThreshold: 400000,
));
echo implode("\n", $pricer->summaryLines('مریم احمدی')) . "\n\n";

$pricer = new OrderPricer(new OrderPricingInput(
    items: [['title' => 'بوف کور', 'qty' => 1, 'price' => 95000]],
    taxRate: 0.09,
    coupon: null,
    shippingFlat: 45000,
    freeShippingThreshold: 400000,
));
echo implode("\n", $pricer->summaryLines('رضا توکلی')) . "\n\n";
