<?php

declare(strict_types=1);

require_once __DIR__ . '/Drink.php';

/**
 * قهوه‌ی ساده — هسته‌ی بدونِ تزئین
 */
final class Espresso implements Drink
{
    public function cost(): int
    {
        return 60_000;
    }

    public function description(): string
    {
        return 'اسپرسو';
    }

    public function layers(): array
    {
        return ['اسپرسو'];
    }
}

final class TurkishCoffee implements Drink
{
    public function cost(): int
    {
        return 45_000;
    }

    public function description(): string
    {
        return 'قهوه‌ی ترک';
    }

    public function layers(): array
    {
        return ['قهوه‌ی ترک'];
    }
}
