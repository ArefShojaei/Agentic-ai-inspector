<?php

declare(strict_types=1);

/**
 * ماشین‌حساب تخفیفِ «بسته به‌زور»:
 * برای هر نوع مشتری/مناسبت یک شرط جدید — نقض OCP.
 */
final class DiscountCalculator
{
    public function __construct(
        private bool $eidSeason = false,
        private bool $blackFriday = false,
    ) {
    }

    public function enableEidSeason(bool $enabled): void
    {
        $this->eidSeason = $enabled;
    }

    public function enableBlackFriday(bool $enabled): void
    {
        $this->blackFriday = $enabled;
    }

    public function calculate(float $price, string $customerType): float
    {
        // هر خرید جدید نوع مشتری یعنی ویرایش همین if/else
        $discount = match ($customerType) {
            'vip' => 0.20,
            'employee' => 0.30,
            'student' => 0.10,
            default => 0.0,
        };

        if ($this->eidSeason) {
            $discount += 0.05; // تخفیف عید
        }

        if ($this->blackFriday) {
            $discount = max($discount, 0.25); // جمعه‌ی سیاه
        }

        // تخفیف تولد؟ جشنواره‌ی نوروز؟ مشتری دائمی؟
        // همه باید این وسط اضافه شوند... فاجعه در حال رخ دادن است

        return round($price * (1 - min($discount, 0.90)), 2);
    }
}
