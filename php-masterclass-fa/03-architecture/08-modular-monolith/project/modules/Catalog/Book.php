<?php

declare(strict_types=1);

namespace Modular\Modules\Catalog;

/**
 * موجودیت داخلی کتاب — فقط ماژول Catalog حق دارد این کلاس را use کند.
 * دقت کنید: موجودیِ انبار (stock) این‌جا نیست؛ آن داده‌ی ماژول Inventory است.
 */
final class Book
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly int $price,
    ) {
    }
}
