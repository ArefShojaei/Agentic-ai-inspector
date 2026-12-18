<?php

declare(strict_types=1);

/**
 * پورت ثانویه (خروجی) — قرارداد «کاتالوگ کتاب‌ها» روی مرز هسته.
 * هسته این interface را «تعریف» می‌کند؛ آداپتورهای بیرونی آن را «پیاده» می‌کنند.
 * هسته نمی‌داند داده از حافظه می‌آید، از JSON یا از MySQL.
 */
interface BookCatalog
{
    /** @return list<Book> */
    public function all(): array;

    public function find(int $id): ?Book;
}
