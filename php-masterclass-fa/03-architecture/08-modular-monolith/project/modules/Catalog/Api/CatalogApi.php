<?php

declare(strict_types=1);

namespace Modular\Modules\Catalog\Api;

/**
 * قرارداد عمومی ماژول Catalog — تنها چیزی که ماژول‌های دیگر مجازند ببینند.
 * (داخل ماژول: Book، BookRepository و منطق قیمت‌گذاری)
 */
interface CatalogApi
{
    /** @return list<BookSnapshot> */
    public function allBooks(): array;

    public function bookById(int $bookId): ?BookSnapshot;
}
