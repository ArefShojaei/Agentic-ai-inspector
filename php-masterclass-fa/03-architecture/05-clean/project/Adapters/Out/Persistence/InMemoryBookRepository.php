<?php

declare(strict_types=1);

namespace Shop\Adapters\Out\Persistence;

use Shop\Entities\Book;
use Shop\UseCases\Port\BookRepository;

/**
 * آداپتور خروجی: مخزن کتاب در حافظه.
 * قرارداد BookRepository را که «UseCase تعریف کرد» پیاده می‌کند؛ اطاعت با آداپتور است.
 */
final class InMemoryBookRepository implements BookRepository
{
    /** @var array<int, Book> */
    private array $books = [];

    public function __construct(Book ...$books)
    {
        foreach ($books as $book) {
            $this->books[$book->id] = $book;
        }
    }

    public function all(): array
    {
        return array_values($this->books);
    }

    public function find(int $id): ?Book
    {
        return $this->books[$id] ?? null;
    }

    public function save(Book $book): void
    {
        $this->books[$book->id] = $book;
    }
}
