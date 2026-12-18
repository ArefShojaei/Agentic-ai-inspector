<?php

declare(strict_types=1);

namespace EventDriven\Domain;

/**
 * کتاب کاتالوگ — با موجودی که مشترک انبار آن را به‌روز می‌کند.
 */
final class Book
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly int $price,
        private int $stock,
    ) {
    }

    public function stock(): int
    {
        return $this->stock;
    }

    public function decrement(int $quantity): void
    {
        $this->stock -= $quantity;
    }
}
