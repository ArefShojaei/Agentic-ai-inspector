<?php

declare(strict_types=1);

/**
 * آداپتور ثانویه: کاتالوگِ مبتنی بر فایل JSON — همان پورت BookCatalog.
 * جابه‌جایی این آداپتور با InMemoryBookRepository (یا آداپتور MySQL فردا)
 * «هیچ» تغییری در هسته نمی‌خواهد؛ کل معنای معماری شش‌ضلعی همین است.
 */
final class JsonBookRepository implements BookCatalog
{
    /** @var list<Book> */
    private readonly array $books;

    public function __construct(string $filePath)
    {
        $raw = json_decode(
            (string) file_get_contents($filePath),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $this->books = array_map(
            static fn (array $row): Book => new Book(
                (int) $row['id'],
                (string) $row['title'],
                (string) $row['author'],
                (int) $row['price'],
            ),
            array_values($raw),
        );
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
