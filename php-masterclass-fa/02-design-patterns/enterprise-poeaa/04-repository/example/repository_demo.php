<?php

declare(strict_types=1);

/**
 * دموی مینیمال Repository — همه‌چیز در یک فایل.
 * Interface مجموعه‌مانند + پیاده‌سازی درون‌حافظه.
 */

interface BookRepositoryInterface
{
    public function add(string $title): int;

    public function findByTitle(string $title): ?array;

    /** @return array<int, array<string, mixed>> */
    public function all(): array;
}

/** پیاده‌سازی درون‌حافظه‌ای — شبیه یک «مجموعه» از کتاب‌ها */
final class InMemoryBookRepository implements BookRepositoryInterface
{
    /** @var array<int, array<string, mixed>> */
    private array $books = [];
    private int $nextId = 1;

    public function add(string $title): int
    {
        $id = $this->nextId++;
        $this->books[$id] = ['id' => $id, 'title' => $title];

        return $id;
    }

    public function findByTitle(string $title): ?array
    {
        foreach ($this->books as $book) {
            if ($book['title'] === $title) {
                return $book;
            }
        }

        return null;
    }

    public function all(): array
    {
        return array_values($this->books);
    }
}

/** مصرف‌کننده فقط Interface را می‌شناسد */
final class Library
{
    public function __construct(
        private readonly BookRepositoryInterface $books,
    ) {
    }

    public function howManyBooks(): int
    {
        return count($this->books->all());
    }
}

// ----- اجرای دمو -----
$repo = new InMemoryBookRepository();
$library = new Library($repo);

$repo->add('POEAA');
$repo->add('Refactoring');
$repo->add('Clean Code');

$book = $repo->findByTitle('Refactoring');
echo "پیدا شد: {$book['title']} (شناسه {$book['id']})\n";
echo 'تعداد کتاب‌ها از دید کتابخانه: ' . $library->howManyBooks() . "\n";
