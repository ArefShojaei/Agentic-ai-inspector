<?php

declare(strict_types=1);

namespace BookWarehouse\Domain;

// دامنه‌ی انبار کتاب: موجودیت Book + استثناهای دامنه
// (درمان Primitive Obsession: کتاب دیگر آرایه‌ی خام نیست)

// استثناهای دامنه — درمان «کد خطا» (مبحث ۵)
abstract class WarehouseException extends \RuntimeException
{
}

final class ValidationException extends WarehouseException
{
}

final class DuplicateBookException extends WarehouseException
{
}

final class BookNotFoundException extends WarehouseException
{
}

final class InsufficientStockException extends WarehouseException
{
}

final class Book
{
    private int $copies;

    public function __construct(
        public readonly string $title,
        public readonly string $isbn,
        public readonly int $price,
        public readonly string $category,
        int $copies,
    ) {
        $this->copies = $copies;
    }

    public function copies(): int
    {
        return $this->copies;
    }

    public function hasEnough(int $count): bool
    {
        return $this->copies >= $count;
    }

    public function reduceCopies(int $count): void
    {
        $this->copies -= $count;
    }
}
