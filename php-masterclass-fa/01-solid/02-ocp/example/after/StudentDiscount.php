<?php

declare(strict_types=1);

/** دانشجوها: ۱۰٪ + برای خریدهای زیر ۵۰۰ هزار تومان ۲٪ اضافه */
final class StudentDiscount implements DiscountStrategy
{
    private const LOW_BUDGET_THRESHOLD = 500_000.0;

    public function label(): string
    {
        return 'دانشجو';
    }

    public function discountPercent(float $price): float
    {
        // منطقِ مخصوصِ این استراتژی داخل خودش است، نه داخل یک if/else مرکزی
        return $price < self::LOW_BUDGET_THRESHOLD ? 0.12 : 0.10;
    }
}
