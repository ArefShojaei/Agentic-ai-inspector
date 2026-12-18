<?php

declare(strict_types=1);

/**
 * سبد خرید — State مربوط به یک کاربر.
 * در اپ واقعی این state در session نگه داشته می‌شود؛
 * اینجا چون درخواست‌ها را در یک پروسه‌ی CLI شبیه‌سازی می‌کنیم،
 * یک نمونه‌ی مشترک بین درخواست‌ها رد و بدل می‌شود.
 */
final class Cart
{
    /** @var array<int, array{book: Book, qty: int}> کلید = شناسه‌ی کتاب */
    private array $items = [];

    public function add(Book $book, int $qty = 1): void
    {
        $id = $book->id;
        $this->items[$id] ??= ['book' => $book, 'qty' => 0];
        $this->items[$id]['qty'] += $qty;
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
        $sum = 0;

        foreach ($this->items as ['book' => $book, 'qty' => $qty]) {
            $sum += $book->price * $qty;
        }

        return $sum;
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
