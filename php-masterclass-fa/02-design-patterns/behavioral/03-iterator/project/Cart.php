<?php

declare(strict_types=1);

/**
 * سبد خرید — تکرارگر دست‌ساز با اینترفیس استاندارد Iterator.
 * ساختار داخلی (آرایه‌ی برچسب‌خورده) کاملاً پنهان است؛
 * مصرف‌کننده فقط foreach می‌زند.
 */
final class Cart implements Iterator, Countable
{
    /** @var array<string, CartItem> itemGuid => item */
    private array $items = [];

    private string $key = ''; // شناسه‌ی ردیف فعلی برای مکان‌نما

    public function addItem(CartItem $item, string $guid): void
    {
        $this->items[$guid] = $item;
    }

    public function removeItem(string $guid): void
    {
        unset($this->items[$guid]);
    }

    public function total(): int
    {
        $sum = 0;

        foreach ($this->items as $item) {
            $sum += $item->subtotal();
        }

        return $sum;
    }

    // ---- Iterator: پیمایش روی کلیدهای آرایه‌ی داخلی ----

    public function current(): CartItem
    {
        return $this->items[$this->key];
    }

    public function key(): string
    {
        return $this->key; // کلید معنادار (guid) — نه شماره‌ی صفر تا n
    }

    public function next(): void
    {
        $keys = array_keys($this->items);
        $pos = array_search($this->key, $keys, true);
        $this->key = $keys[$pos + 1] ?? '';
    }

    public function rewind(): void
    {
        $this->key = array_key_first($this->items) ?? '';
    }

    public function valid(): bool
    {
        return $this->key !== '' && isset($this->items[$this->key]);
    }

    // ---- Countable: امکان count($cart) ----

    public function count(): int
    {
        return count($this->items);
    }
}
