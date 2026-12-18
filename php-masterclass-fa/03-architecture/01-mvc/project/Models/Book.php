<?php

declare(strict_types=1);

/**
 * مدل «کتاب» — یک موجودیت ساده با مشخصات فقط‌خواندنی (readonly).
 */
final class Book
{
    /**
     * @param int $price قیمت به تومان
     */
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly string $author,
        public readonly int $price,
    ) {
    }

    /** قیمت فرمت‌شده برای نمایش، مثل «۴۵۰٬۰۰۰ تومان» */
    public function formattedPrice(): string
    {
        return number_format($this->price) . ' تومان';
    }
}
