<?php

declare(strict_types=1);

/** یک قلم از سبد خرید */
final class CartItem
{
    public function __construct(
        public readonly string $name,
        public readonly int $price,   // تومان
        public readonly int $qty = 1,
    ) {
    }

    public function subtotal(): int
    {
        return $this->price * $this->qty;
    }
}
