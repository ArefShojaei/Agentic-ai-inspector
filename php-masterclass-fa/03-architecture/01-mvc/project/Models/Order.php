<?php

declare(strict_types=1);

/**
 * مدل «سفارش» — از روی سبد خرید ساخته می‌شود.
 */
final class Order
{
    /**
     * @param list<array{book: Book, qty: int}> $items
     */
    public function __construct(
        public readonly string $orderNumber,
        public readonly array $items,
        public readonly int $total,
        public readonly string $placedAt,
    ) {
    }

    public static function fromCart(Cart $cart, int $sequence): self
    {
        $number = sprintf('ORD-%s-%03d', date('ymd'), $sequence);

        return new self(
            orderNumber: $number,
            items: array_values($cart->items()),
            total: $cart->total(),
            placedAt: date('Y-m-d H:i:s'),
        );
    }
}
