<?php

declare(strict_types=1);

namespace Shop\Entities;

/**
 * آیتم خط سفارش — داده‌ی خالص دامنه.
 */
final class OrderItem
{
    public function __construct(
        public readonly int $bookId,
        public readonly string $title,
        public readonly int $unitPrice,
        public readonly int $quantity,
    ) {
    }

    public function lineTotal(): int
    {
        return $this->unitPrice * $this->quantity;
    }
}
