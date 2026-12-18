<?php

declare(strict_types=1);

/**
 * قرارداد دسترسی به کتاب‌ها — تعریفش در دامنه، پیاده‌سازی‌اش در زیرساخت.
 * به این ترتیب وابستگی جهتِ درست پیدا می‌کند (Dependency Inversion):
 * زیرساخت به دامنه وابسته است، نه برعکس.
 */
interface BookRepository
{
    /** @return list<Book> */
    public function all(): array;

    public function find(int $id): ?Book;
}
