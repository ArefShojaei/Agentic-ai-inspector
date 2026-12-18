<?php

declare(strict_types=1);

/**
 * ماشین‌حساب قیمت: «بسته» برای تغییر، «باز» برای استراتژی جدید.
 * این کلاس درباره‌ی هیچ نوع مشتری/مناسبتی چیزی نمی‌داند و هرگز تغییر نمی‌کند.
 */
final class PriceCalculator
{
    private const MAX_DISCOUNT = 0.90;

    public function __construct(private readonly DiscountStrategy $strategy)
    {
    }

    public function finalPrice(float $price): float
    {
        $percent = min($this->strategy->discountPercent($price), self::MAX_DISCOUNT);

        return round($price * (1 - $percent), 2);
    }

    public function describe(float $price): string
    {
        return sprintf(
            '%s: %s ← %s تومان',
            $this->strategy->label(),
            number_format($price),
            number_format($this->finalPrice($price)),
        );
    }
}
