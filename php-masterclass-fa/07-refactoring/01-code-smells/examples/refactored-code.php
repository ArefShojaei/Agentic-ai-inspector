<?php

declare(strict_types=1);

// ─────────────────────────────────────────────────────────────
// کد «بعد»: همان گزارش فروش، همان خروجی — اما بدون بوی کد
//   Long Method        → متدهای کوچکِ تک‌وظیفه (subtotalOf، discountOf، ...)
//   Magic Numbers      → ثابت‌های نام‌دار (TAX_RATE، ...)
//   Primitive Obsession → OrderItem / Order / CustomerType
//   Duplicate Code     → قالب‌بندی در یک متد مشترک
//   Long Parameter List → یک شیء Order به‌جای ۸ پارامتر
//   Data Clumps        → (name, type) تبدیل به Customer شد
//   Comments           → کد خودش گویاست؛ کامنت تزئینی حذف شد
// ─────────────────────────────────────────────────────────────

// بوی Primitive Obsection درمان شد: «نوع مشتری» یک enum واقعی است
enum CustomerType: string
{
    case Vip = 'vip';
    case Staff = 'staff';
    case Regular = 'regular';

    /** نام فارسی برای نمایش */
    public function label(): string
    {
        return match ($this) {
            self::Vip => 'ویژه',
            self::Staff => 'کارمند',
            self::Regular => 'عادی',
        };
    }
}

// Data Clump + Primitive Obsession درمان شد
final class Customer
{
    public function __construct(
        public readonly string $name,
        public readonly CustomerType $type,
    ) {
    }
}

final class OrderItem
{
    public function __construct(
        public readonly string $title,
        public readonly int $qty,
        public readonly int $price,
    ) {
    }

    /** مبلغ این ردیف: قیمت × تعداد */
    public function total(): int
    {
        return $this->qty * $this->price;
    }
}

final class Order
{
    /** @param list<OrderItem> $items */
    public function __construct(
        public readonly Customer $customer,
        public readonly array $items,
    ) {
    }

    public function subtotal(): int
    {
        return array_sum(array_map(fn (OrderItem $i) => $i->total(), $this->items));
    }

    /** تخفیف بر اساس نوع مشتری — منطقِ گم‌شده حالا یک متدِ نام‌دار است */
    public function discount(): float
    {
        $sub = $this->subtotal();
        return match ($this->customer->type) {
            CustomerType::Vip => $sub * DiscountRate::VIP,
            CustomerType::Staff => $sub * DiscountRate::STAFF,
            CustomerType::Regular => $sub > DiscountRate::REGULAR_THRESHOLD
                ? $sub * DiscountRate::REGULAR
                : 0.0,
        };
    }
}

// Magic Numbers درمان شد: همه‌ی ثابت‌ها یک‌جا و با نام
final class DiscountRate
{
    public const float VIP = 0.15;
    public const float STAFF = 0.25;
    public const float REGULAR = 0.05;
    public const int REGULAR_THRESHOLD = 400000;
}

final class TaxRate
{
    public const float RATE = 0.09;
}

// Long Method و Duplicate Code درمان شد: قالب‌بندی، فقط یک‌جا
final class ReportFormatter
{
    public function orderLine(Order $order, float $final): string
    {
        $label = sprintf('%s (%s)', $order->customer->name, $order->customer->type->label());

        return sprintf("%s: %s تومان\n", $label, $this->money($final));
    }

    public function itemLine(OrderItem $item): string
    {
        return sprintf("  - %s × %d = %s تومان\n", $item->title, $item->qty, $this->money($item->total()));
    }

    /** عدد → رشته‌ی پولی؛ تنها نقطه‌ی قالب‌بندی عدد در کل برنامه */
    public function money(float $amount): string
    {
        return number_format($amount, 0, '.', '،');
    }
}

final class SalesReport
{
    public function __construct(private readonly ReportFormatter $formatter = new ReportFormatter())
    {
    }

    public function render(array $orders): string
    {
        $out = "گزارش فروش کتاب‌فروشی\n";
        $out .= str_repeat('―', 44) . "\n";

        $grandTotal = 0;
        $totalDiscount = 0;
        foreach ($orders as $order) {
            $summary = $this->priceOrder($order);
            $grandTotal += $summary['final'];
            $totalDiscount += $summary['discount'];

            $out .= $this->formatter->orderLine($order, $summary['final']);
            foreach ($order->items as $item) {
                $out .= $this->formatter->itemLine($item);
            }
        }

        return $out . $this->summarySection($grandTotal, $totalDiscount, count($orders));
    }

    /** قیمت نهایی یک سفارش: تخفیف سپس مالیات — برمی‌گرداند [discount, tax, final] */
    private function priceOrder(Order $order): array
    {
        $discount = $order->discount();
        $taxable = $order->subtotal() - $discount;
        $tax = $taxable * TaxRate::RATE;

        return ['discount' => $discount, 'tax' => $tax, 'final' => $taxable + $tax];
    }

    private function summarySection(float $grandTotal, float $totalDiscount, int $count): string
    {
        $avg = $count > 0 ? $grandTotal / $count : 0;

        return str_repeat('―', 44) . "\n"
            . sprintf("جمع فروش نهایی: %s تومان\n", $this->formatter->money($grandTotal))
            . sprintf("جمع تخفیف‌ها: %s تومان\n", $this->formatter->money($totalDiscount))
            . sprintf("میانگین هر سفارش: %s تومان\n", $this->formatter->money($avg));
    }
}

// ─── همان داده‌ها، این‌بار به‌صورت شیء ───
$orders = [
    new Order(new Customer('سارا محمدی', CustomerType::Vip), [
        new OrderItem('مردی به نام اُو', 2, 85000),
        new OrderItem('خوکداری و پرورش آن', 1, 120000),
    ]),
    new Order(new Customer('امیر رضایی', CustomerType::Regular), [
        new OrderItem('بوف کور', 1, 95000),
    ]),
    new Order(new Customer('نگار کریمی', CustomerType::Vip), [
        new OrderItem('صد سال تنهایی', 3, 150000),
    ]),
    new Order(new Customer('حسین قاسمی', CustomerType::Staff), [
        new OrderItem('مسخ', 1, 70000),
    ]),
    new Order(new Customer('رضا توکلی', CustomerType::Regular), [
        new OrderItem('کلیدر', 2, 180000),
        new OrderItem('سووشون', 2, 110000),
    ]),
];

echo (new SalesReport())->render($orders);
