<?php

declare(strict_types=1);

require_once __DIR__ . '/MenuComponent.php';

/**
 * برگ (Leaf): یک غذای واقعی — دیگر بچه ندارد
 */
final class Dish implements MenuComponent
{
    public function __construct(
        private readonly string $name,
        private readonly int $price, // تومان
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function price(): int
    {
        return $this->price;
    }

    public function isLeaf(): bool
    {
        return true;
    }

    public function render(int $depth = 0): string
    {
        return sprintf(
            '%s- %s: %s تومان',
            str_repeat('  ', $depth),
            $this->name,
            number_format($this->price),
        );
    }
}
