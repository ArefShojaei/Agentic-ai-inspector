<?php

declare(strict_types=1);

/**
 * آداپتور ثانویه: کاتالوگِ درون‌حافظه — پیاده‌سازی پورت BookCatalog.
 * برای تست و دمو؛ جایگزینی‌اش هیچ تغییری در هسته نمی‌خواهد.
 */
final class InMemoryBookRepository implements BookCatalog
{
    /** @var list<Book> */
    private readonly array $books;

    public function __construct()
    {
        $this->books = [
            new Book(1, 'PHP Objects, Patterns, and Practice', 'Matt Zandstra', 480_000),
            new Book(2, 'Clean Code (کد تمیز)', 'Robert C. Martin', 520_000),
            new Book(3, 'The Pragmatic Programmer', 'Hunt & Thomas', 450_000),
        ];
    }

    public function all(): array
    {
        return $this->books;
    }

    public function find(int $id): ?Book
    {
        foreach ($this->books as $book) {
            if ($book->id === $id) {
                return $book;
            }
        }

        return null;
    }
}
