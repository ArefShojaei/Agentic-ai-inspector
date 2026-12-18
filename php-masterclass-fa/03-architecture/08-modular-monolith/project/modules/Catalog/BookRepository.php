<?php

declare(strict_types=1);

namespace Modular\Modules\Catalog;

/**
 * مخزن داخلی کتاب‌ها — «دیتابیس خصوصی» ماژول Catalog؛ بیرون از مرز قابل دسترسی نیست.
 */
final class BookRepository
{
    /** @var array<int, Book> */
    private array $books;

    public function __construct()
    {
        $this->books = [
            1 => new Book(1, 'Clean Architecture', 620_000),
            2 => new Book(2, 'PHP Objects, Patterns, and Practice', 480_000),
            3 => new Book(3, 'Domain-Driven Design', 750_000),
        ];
    }

    /** @return list<Book> */
    public function all(): array
    {
        return array_values($this->books);
    }

    public function find(int $id): ?Book
    {
        return $this->books[$id] ?? null;
    }
}
