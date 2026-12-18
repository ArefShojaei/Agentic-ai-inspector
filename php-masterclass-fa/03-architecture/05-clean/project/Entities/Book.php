<?php

declare(strict_types=1);

namespace Shop\Entities;

/**
 * موجودیت کتاب — لایه‌ی Entities (قلب معماری).
 * هیچ use بیرونی ندارد؛ نه دیتابیس می‌شناسد، نه وب، نه درگاه پرداخت.
 */
final class Book
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly string $author,
        public readonly int $price,
        private int $stock,
    ) {
    }

    public function stock(): int
    {
        return $this->stock;
    }

    /**
     * قاعده‌ی دامنه: رزرو تعدادی از موجودی؛ اگر ناکافی بود، خطای دامنه پرتاب می‌شود.
     */
    public function reserve(int $quantity): void
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('تعداد باید حداقل ۱ باشد.');
        }
        if ($quantity > $this->stock) {
            throw new Exception\OutOfStockException($this, $quantity);
        }
        $this->stock -= $quantity;
    }

    public function formattedPrice(): string
    {
        return number_format($this->price) . ' تومان';
    }
}
