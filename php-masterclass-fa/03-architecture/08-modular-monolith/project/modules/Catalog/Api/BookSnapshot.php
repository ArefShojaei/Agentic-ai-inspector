<?php

declare(strict_types=1);

namespace Modular\Modules\Catalog\Api;

/**
 * عکس لحظه‌ای کتاب — DTO عمومی ماژول Catalog.
 * ماژول‌های دیگر هرگز با موجودیت داخلی Book کار نمی‌کنند، فقط با این عکس.
 */
final class BookSnapshot
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly int $price,
    ) {
    }
}
