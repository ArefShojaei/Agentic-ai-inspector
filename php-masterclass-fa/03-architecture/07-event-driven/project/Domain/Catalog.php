<?php

declare(strict_types=1);

namespace EventDriven\Domain;

/**
 * کاتالوگ فروشگاه — داده‌ی اولیه‌ی دموی ما.
 */
final class Catalog
{
    /** @var array<int, Book> */
    private array $books;

    public function __construct()
    {
        $this->books = [
            1 => new Book(1, 'Clean Architecture', 620_000, 10),
            2 => new Book(2, 'PHP Objects, Patterns, and Practice', 480_000, 4),
            3 => new Book(3, 'Domain-Driven Design', 750_000, 8),
        ];
    }

    public function find(int $id): ?Book
    {
        return $this->books[$id] ?? null;
    }

    /** @return list<Book> */
    public function all(): array
    {
        return array_values($this->books);
    }
}
