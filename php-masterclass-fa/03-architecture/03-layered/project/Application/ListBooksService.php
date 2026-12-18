<?php

declare(strict_types=1);

/**
 * کاربرد: فهرست‌کردن کاتالوگ کتاب‌ها.
 * Application فقط با قراردادهای دامنه (BookRepository) کار می‌کند،
 * نمی‌داند داده از حافظه می‌آید یا از فایل یا از MySQL.
 */
final class ListBooksService
{
    public function __construct(
        private readonly BookRepository $books,
    ) {
    }

    /** @return list<Book> */
    public function execute(): array
    {
        return $this->books->all();
    }
}
