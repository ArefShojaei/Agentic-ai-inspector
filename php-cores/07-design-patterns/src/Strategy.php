<?php

declare(strict_types=1);

namespace Cores\Patterns\Behavioral;

/**
 * الگوی Strategy — الگوریتم حمل‌ونقل را در زمان اجرا عوض می‌کنیم؛
 * به‌جای if/else های پنج‌شاخه، هر استراتژی یک کلاسِ باقرارداد.
 */
interface ShippingStrategy
{
    public function cost(int $weightGrams): int;   // ریال
    public function eta(): string;                 // زمان تحویل تقریبی
}

final class PostStrategy implements ShippingStrategy
{
    public function cost(int $weightGrams): int
    {
        return 45_000 + ($weightGrams > 1000 ? 10_000 : 0);
    }

    public function eta(): string
    {
        return '۵ تا ۷ روز کاری';
    }
}

final class ExpressStrategy implements ShippingStrategy
{
    public function cost(int $weightGrams): int
    {
        return 120_000 + intdiv($weightGrams, 500) * 15_000;
    }

    public function eta(): string
    {
        return '۲۴ ساعت';
    }
}

final class PickupStrategy implements ShippingStrategy
{
    public function cost(int $weightGrams): int
    {
        return 0;   // تحویل حضوری رایگان
    }

    public function eta(): string
    {
        return 'امروز، تحویل حضوری';
    }
}

/**
 * Context — شمشی که استراتژی در آن می‌نشیند.
 * در لاراول همین الگو داخل Cache/Log driver ها و
 * PricingStrategy های سرویس‌ها دیده می‌شود.
 */
final class ShipmentCalculator
{
    public function __construct(
        private ShippingStrategy $strategy,
    ) {
    }

    public function withStrategy(ShippingStrategy $strategy): self
    {
        return new self($strategy);   // نامتغیر: نسخهٔ جدید، بدون تغییر موجود
    }

    public function quote(int $weightGrams): array
    {
        return [
            'cost' => $this->strategy->cost($weightGrams),
            'eta'  => $this->strategy->eta(),
        ];
    }
}
