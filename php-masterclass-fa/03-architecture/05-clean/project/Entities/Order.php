<?php

declare(strict_types=1);

namespace Shop\Entities;

/**
 * موجودیت سفارش — قواعد «سفارش معتبر چه شکلی است» این‌جاست، نه در کنترلر.
 */
final class Order
{
    /** @var list<OrderItem> */
    private array $items = [];

    private OrderStatus $status = OrderStatus::Pending;

    private function __construct(
        public readonly string $orderId,
        public readonly string $customer,
    ) {
    }

    public static function place(string $orderId, string $customer): self
    {
        return new self($orderId, $customer);
    }

    /**
     * افزودن کتاب به سفارش؛ قاعده‌ی موجودی داخل Book خودش را اجرا می‌کند.
     */
    public function add(Book $book, int $quantity): void
    {
        $book->reserve($quantity);
        $this->items[] = new OrderItem(
            bookId: $book->id,
            title: $book->title,
            unitPrice: $book->price,
            quantity: $quantity,
        );
    }

    public function markPaid(): void
    {
        $this->status = OrderStatus::Paid;
    }

    public function markFailed(): void
    {
        $this->status = OrderStatus::Failed;
    }

    public function status(): OrderStatus
    {
        return $this->status;
    }

    /** @return list<OrderItem> */
    public function items(): array
    {
        return $this->items;
    }

    public function total(): int
    {
        return array_sum(array_map(static fn (OrderItem $item): int => $item->lineTotal(), $this->items));
    }

    public function itemCount(): int
    {
        return array_sum(array_map(static fn (OrderItem $item): int => $item->quantity, $this->items));
    }
}
