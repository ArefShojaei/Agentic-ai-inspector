<?php

declare(strict_types=1);

/** رویداد «سفارش ثبت شد» */
final class OrderPlaced
{
    public function __construct(
        public readonly int $orderId,
        public readonly string $customer,
        public readonly float $total,
    ) {
    }
}
