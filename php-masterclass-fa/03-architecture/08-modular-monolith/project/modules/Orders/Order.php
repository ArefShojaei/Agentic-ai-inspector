<?php

declare(strict_types=1);

namespace Modular\Modules\Orders;

/**
 * موجودیت داخلی سفارش — فقط داخل مرز ماژول Orders زنده است.
 */
final class Order
{
    /**
     * @param list<array{bookId: int, title: string, qty: int, price: int}> $lines
     */
    public function __construct(
        public readonly string $orderId,
        public readonly string $customer,
        public readonly array $lines,
        public readonly int $total,
    ) {
    }

    public function itemCount(): int
    {
        return array_sum(array_map(static fn (array $line): int => $line['qty'], $this->lines));
    }
}
