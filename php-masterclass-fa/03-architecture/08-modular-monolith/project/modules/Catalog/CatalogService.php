<?php

declare(strict_types=1);

namespace Modular\Modules\Catalog;

use Modular\Modules\Catalog\Api\BookSnapshot;
use Modular\Modules\Catalog\Api\CatalogApi;

/**
 * پیاده‌سازی داخلی قرارداد CatalogApi — داخلی چون بیرون از ماژول
 * فقط interface دیده می‌شود، نه این کلاس.
 */
final class CatalogService implements CatalogApi
{
    public function __construct(private readonly BookRepository $books)
    {
    }

    public function allBooks(): array
    {
        return array_map(
            static fn (Book $book): BookSnapshot => new BookSnapshot($book->id, $book->title, $book->price),
            $this->books->all(),
        );
    }

    public function bookById(int $bookId): ?BookSnapshot
    {
        $book = $this->books->find($bookId);
        if ($book === null) {
            return null;
        }

        return new BookSnapshot($book->id, $book->title, $book->price);
    }
}
