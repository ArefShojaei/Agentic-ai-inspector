<?php

declare(strict_types=1);

/**
 * سبد خرید — شیء state دامنه.
 * در اپ واقعی بین درخواست‌ها در session نگه داشته می‌شود (سطح Presentation)
 * ولی خودش، دامنه است: فقط قواعد سبد را می‌داند.
 */
final class Cart
{
    /** @var array<int, array{book: Book, qty: int}> */
    private array $items = [];

    public function add(Book $book, int $qty = 1): void
    {
        $this->items[$book->id] ??= ['book' => $book, 'qty' => 0];
        $this->items[$book->id]['qty'] += $qty;
    }

    /** @return array<int, array{book: Book, qty: int}> */
    public function items(): array
    {
        return $this->items;
    }

    public function count(): int
    {
        return array_sum(array_column($this->items, 'qty'));
    }

    public function total(): int
    {
        return array_sum(array_map(
            static fn (array $i): int => $i['book']->price * $i['qty'],
            $this->items,
        ));
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function clear(): void
    {
        $this->items = [];
    }
}
