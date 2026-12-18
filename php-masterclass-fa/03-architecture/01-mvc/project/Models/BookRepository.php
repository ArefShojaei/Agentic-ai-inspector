<?php

declare(strict_types=1);

/**
 * «Model» در نقش منبع داده: کاتالوگ کتاب‌ها را نگه می‌دارد.
 * در پروژه‌ی واقعی این کلاس با دیتابیس (مثلاً Eloquent) حرف می‌زند؛
 * اینجا برای اجرای بدون وابستگی، داده را در حافظه seed کرده‌ایم.
 */
final class BookRepository
{
    /** @var list<Book> */
    private readonly array $books;

    public function __construct()
    {
        $this->books = [
            new Book(1, 'PHP Objects, Patterns, and Practice', 'Matt Zandstra', 480_000),
            new Book(2, 'Clean Code (کد تمیز)', 'Robert C. Martin', 520_000),
            new Book(3, 'The Pragmatic Programmer', 'Hunt & Thomas', 450_000),
            new Book(4, 'Refactoring (بازآرایی کد)', 'Martin Fowler', 590_000),
            new Book(5, 'Domain-Driven Design', 'Eric Evans', 750_000),
        ];
    }

    /** @return list<Book> */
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
