<?php

declare(strict_types=1);

namespace BookWarehouse\Service;

use BookWarehouse\Domain\Book;
use BookWarehouse\Domain\BookRepository;
use BookWarehouse\Domain\DuplicateBookException;
use BookWarehouse\Domain\InsufficientStockException;
use BookWarehouse\Domain\ValidationException;

/** آمار انبار به‌صورت شیء ارزش (Value Object) */
final class WarehouseStats
{
    public function __construct(
        public readonly int $titles,
        public readonly int $copies,
        public readonly int $totalValue,
        public readonly int $averagePrice,
    ) {
    }
}

/** منطق کسب‌وکار انبار — اعتبارسنجی و قوانین، بدون هیچ اطلاعی از کنسول */
final class InventoryService
{
    /** درمان Magic Number: آستانه‌ی موجودی کم */
    public const LOW_STOCK_THRESHOLD = 5;

    public function __construct(private readonly BookRepository $repository)
    {
    }

    /** @throws ValidationException|DuplicateBookException */
    public function addBook(string $title, string $isbn, int $price, int $copies, string $category): Book
    {
        $title = trim($title);
        $isbn = trim($isbn);
        if ($title === '') {
            throw new ValidationException('عنوان کتاب خالی است.');
        }
        if ($isbn === '') {
            throw new ValidationException('شابک کتاب خالی است.');
        }
        if ($price <= 0) {
            throw new ValidationException('قیمت کتاب باید مثبت باشد.');
        }
        if ($copies <= 0) {
            throw new ValidationException('تعداد نسخه‌ها باید مثبت باشد.');
        }

        $book = new Book($title, $isbn, $price, $category, $copies);
        $this->repository->add($book);

        return $book;
    }

    /** @throws ValidationException|BookNotFoundException|InsufficientStockException */
    public function sellBook(string $isbn, int $copies): Book
    {
        $isbn = trim($isbn);
        if ($isbn === '') {
            throw new ValidationException('شابک کتاب خالی است.');
        }
        if ($copies <= 0) {
            throw new ValidationException('تعداد نسخه‌ها باید مثبت باشد.');
        }

        $book = $this->repository->findByIsbn($isbn);
        if (!$book->hasEnough($copies)) {
            throw new InsufficientStockException(
                sprintf('موجودی «%s» فقط %d نسخه است.', $book->title, $book->copies())
            );
        }
        $book->reduceCopies($copies);

        return $book;
    }

    /** @return list<Book> */
    public function searchByTitle(string $term): array
    {
        $term = trim($term);
        if ($term === '') {
            throw new ValidationException('عبارت جستجو خالی است.');
        }

        return $this->repository->searchByTitle($term);
    }

    /** @return list<Book> */
    public function lowStockBooks(): array
    {
        return array_values(array_filter(
            $this->repository->all(),
            fn (Book $b) => $b->copies() < self::LOW_STOCK_THRESHOLD
        ));
    }

    public function stats(): WarehouseStats
    {
        $books = $this->repository->all();
        $titles = count($books);
        $copies = 0;
        $value = 0;
        $priceSum = 0;
        foreach ($books as $book) {
            $copies += $book->copies();
            $value += $book->copies() * $book->price;
            $priceSum += $book->price;
        }
        $avg = $titles > 0 ? (int) round($priceSum / $titles) : 0;

        return new WarehouseStats($titles, $copies, $value, $avg);
    }
}
