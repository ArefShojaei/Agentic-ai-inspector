<?php

declare(strict_types=1);

/** محصول فروشگاه — داده‌ی خام؛ هیچ چیزی از زبان جستجو نمی‌داند */
final class Product
{
    public function __construct(
        public readonly string $title,
        public readonly string $brand,
        public readonly int $price,     // تومان
        public readonly int $stock,     // تعداد موجودی
        public readonly float $rating,  // ۰ تا ۵
    ) {
    }
}
