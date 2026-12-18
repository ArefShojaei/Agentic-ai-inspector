<?php

declare(strict_types=1);

namespace BookWarehouse\Domain;

// مخزن کتاب‌ها — یکجا مسئول ذخیره‌سازی (اینجا: در حافظه)
final class BookRepository
{
    /** @var array<string, Book> */
    private array $books = [];

    /** @throws DuplicateBookException */
    public function add(Book $book): void
    {
        if (isset($this->books[$book->isbn])) {
            throw new DuplicateBookException("کتابی با شابک {$book->isbn} قبلاً ثبت شده است.");
        }
        $this->books[$book->isbn] = $book;
    }

    /** @throws BookNotFoundException */
    public function findByIsbn(string $isbn): Book
    {
        return $this->books[$isbn] ?? throw new BookNotFoundException("کتابی با شابک {$isbn} یافت نشد.");
    }

    /** @return list<Book> */
    public function searchByTitle(string $term): array
    {
        return array_values(array_filter(
            $this->books,
            fn (Book $b) => mb_stripos($b->title, $term) !== false
        ));
    }

    /** @return list<Book> */
    public function all(): array
    {
        return array_values($this->books);
    }
}
