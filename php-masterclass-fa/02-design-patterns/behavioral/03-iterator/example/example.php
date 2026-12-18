<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی تکرارگر (Iterator)
 * پیمایش کتاب‌های قفسه بدون افشای آرایه‌ی داخلی.
 * اجرا: php example/example.php
 */

final class Book
{
    public function __construct(public readonly string $title)
    {
    }
}

/** قفسه‌ی کتاب — خودش اینترفیس Iterator را پیاده می‌کند (تکرارگر دست‌ساز) */
final class Bookshelf implements Iterator
{
    /** @var Book[] */
    private array $books = []; // ساختار داخلی کاملاً private

    public function add(Book $book): void
    {
        $this->books[] = $book;
    }

    public function removeLast(): void
    {
        array_pop($this->books);
    }

    // ---- پیاده‌سازی Iterator (موقعیت فعلی را خودمان نگه می‌داریم) ----

    public function current(): Book
    {
        return $this->books[$this->position];
    }

    public function key(): int
    {
        return $this->position;
    }

    public function next(): void
    {
        $this->position++;
    }

    public function rewind(): void
    {
        $this->position = 0;
    }

    public function valid(): bool
    {
        return isset($this->books[$this->position]);
    }

    private int $position = 0; // موقعیت مکان‌نما
}

$shelf = new Bookshelf();
$shelf->add(new Book('من خرس نیستم'));
$shelf->add(new Book('پاییز فصل آخر سال است'));
$shelf->add(new Book('هزار سال خیال'));

// مصرف‌کننده فقط foreach می‌زند و نمی‌داند داخل قفسه آرایه است یا درخت
foreach ($shelf as $index => $book) {
    echo ($index + 1), '. ', $book->title, PHP_EOL;
}

// حتی می‌شود همزمان از دو قفسه پیمایش کرد؛ چون state مکان‌نما داخل خود شیء است
echo 'پیمایش دوباره با for دستی: ';
for ($shelf->rewind(); $shelf->valid(); $shelf->next()) {
    echo $shelf->current()->title, ' | ';
}
echo PHP_EOL;
