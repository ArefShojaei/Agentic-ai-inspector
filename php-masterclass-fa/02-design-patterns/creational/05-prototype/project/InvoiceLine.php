<?php

declare(strict_types=1);

/**
 * آیتم‌های صورت‌حساب — شیء ارزشی کوچک
 */
final class InvoiceLine
{
    public function __construct(
        public readonly string $description,
        public readonly int $quantity,
        public readonly int $unitPrice, // ریال
    ) {
    }

    public function total(): int
    {
        return $this->quantity * $this->unitPrice;
    }

    public function __clone()
    {
        // خطوط صورت‌حساب شیء تغییرناپذیرند؛ clone پیش‌فرض کافی است
    }
}
