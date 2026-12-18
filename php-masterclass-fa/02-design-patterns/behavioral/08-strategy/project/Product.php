<?php

declare(strict_types=1);

/** محصول فروشگاه */
final class Product
{
    public function __construct(
        public readonly string $title,
        public readonly int $price,        // تومان
        public readonly float $rating,     // ۰ تا ۵
        public readonly int $ageDays,      // چند روز از انتشار گذشته
    ) {
    }
}
