<?php

declare(strict_types=1);

/**
 * قرارداد استراتژی تخفیف — نقطه‌ی «باز» بودن سیستم.
 * قاعده‌ی جدید = کلاس جدیدِ پیاده‌سازِ همین قرارداد، بدون دست‌زدن به کد قبلی.
 */
interface DiscountStrategy
{
    public function label(): string;

    /** درصد تخفیف این استراتژی برای قیمت داده‌شده (۰ تا ۰٫۹) */
    public function discountPercent(float $price): float;
}
