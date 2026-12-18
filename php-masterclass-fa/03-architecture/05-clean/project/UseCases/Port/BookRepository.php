<?php

declare(strict_types=1);

namespace Shop\UseCases\Port;

use Shop\Entities\Book;

/**
 * پورت خروجی (Output Port) — قرارداد دسترسی به کتاب‌ها.
 * UseCase نمی‌داند پشت این قرارداد حافظه است، JSON است یا MySQL.
 */
interface BookRepository
{
    /** @return list<Book> */
    public function all(): array;

    public function find(int $id): ?Book;

    /** ذخیره‌ی تغییرات کتاب (مثل کاهش موجودی پس از رزرو) */
    public function save(Book $book): void;
}
