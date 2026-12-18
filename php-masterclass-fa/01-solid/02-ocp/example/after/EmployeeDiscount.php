<?php

declare(strict_types=1);

/** کارمندان: ۳۰٪ ثابت */
final class EmployeeDiscount implements DiscountStrategy
{
    public function label(): string
    {
        return 'کارمند';
    }

    public function discountPercent(float $price): float
    {
        return 0.30;
    }
}
