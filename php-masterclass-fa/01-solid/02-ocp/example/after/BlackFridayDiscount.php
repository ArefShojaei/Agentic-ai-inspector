<?php

declare(strict_types=1);

/** جمعه‌ی سیاه: ۲۵٪ برای سبد بالای یک میلیون، ۱۵٪ برای کمتر از آن */
final class BlackFridayDiscount implements DiscountStrategy
{
    public function label(): string
    {
        return 'جمعه‌ی سیاه';
    }

    public function discountPercent(float $price): float
    {
        return $price >= 1_000_000.0 ? 0.25 : 0.15;
    }
}
