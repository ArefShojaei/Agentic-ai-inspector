<?php

declare(strict_types=1);

/**
 * موجودیت کتاب — ساکن لایه‌ی دامنه (Domain).
 * این کلاس هیچ فریمی از نمایش یا زیرساخت نمی‌داند.
 */
final class Book
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly string $author,
        public readonly int $price,
    ) {
    }

    public function formattedPrice(): string
    {
        return number_format($this->price) . ' تومان';
    }
}
