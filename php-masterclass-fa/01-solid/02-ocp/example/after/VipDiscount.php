<?php

declare(strict_types=1);

/** مشتریان VIP: ۲۰٪ ثابت */
final class VipDiscount implements DiscountStrategy
{
    public function label(): string
    {
        return 'مشتری VIP';
    }

    public function discountPercent(float $price): float
    {
        return 0.20;
    }
}
