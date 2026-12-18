<?php

declare(strict_types=1);

/** استراتژیِ «جدید» که بعداً فقط با افزودن همین فایل به پروژه اضافه شد */
final class BirthdayDiscount implements DiscountStrategy
{
    public function label(): string
    {
        return 'تولد مشتری';
    }

    public function discountPercent(float $price): float
    {
        return 0.18;
    }
}
