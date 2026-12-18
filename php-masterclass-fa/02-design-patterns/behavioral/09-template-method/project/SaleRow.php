<?php

declare(strict_types=1);

/** یک ردیف فروش برای گزارش */
final class SaleRow
{
    public function __construct(
        public readonly string $product,
        public readonly int $qty,
        public readonly int $revenue, // تومان
    ) {
    }
}
