<?php

declare(strict_types=1);

require_once __DIR__ . '/Drink.php';

/**
 * تزئین‌گر پایه: خودش Drink است و یک Drink را در خود نگه می‌دارد.
 * همه‌ی افزودنی‌ها فقط «قیمت و توضیحِ خودشان» را اضافه می‌کنند.
 */
abstract class DrinkDecorator implements Drink
{
    public function __construct(protected readonly Drink $inner)
    {
    }

    public function layers(): array
    {
        return [...$this->inner->layers(), static::LAYER_NAME];
    }
}

final class Milk extends DrinkDecorator
{
    public const string LAYER_NAME = 'شیر';

    public function cost(): int
    {
        return $this->inner->cost() + 10_000;
    }

    public function description(): string
    {
        return $this->inner->description() . ' + شیر';
    }
}

final class Caramel extends DrinkDecorator
{
    public const string LAYER_NAME = 'کارامل';

    public function cost(): int
    {
        return $this->inner->cost() + 15_000;
    }

    public function description(): string
    {
        return $this->inner->description() . ' + کارامل';
    }
}

final class WhippedCream extends DrinkDecorator
{
    public const string LAYER_NAME = 'خامه';

    public function cost(): int
    {
        return $this->inner->cost() + 12_000;
    }

    public function description(): string
    {
        return $this->inner->description() . ' + خامه';
    }
}

final class ExtraShot extends DrinkDecorator
{
    public const string LAYER_NAME = 'شات اضافه';

    public function cost(): int
    {
        return $this->inner->cost() + 18_000;
    }

    public function description(): string
    {
        return $this->inner->description() . ' + شات اضافه';
    }
}
