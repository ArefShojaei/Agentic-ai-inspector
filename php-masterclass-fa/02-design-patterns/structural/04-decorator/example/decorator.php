<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی Decorator (تزئین‌گر)
 * اجرا: php example/decorator.php
 */

interface Coffee
{
    public function cost(): int;

    public function description(): string;
}

final class SimpleCoffee implements Coffee
{
    public function cost(): int
    {
        return 50_000;
    }

    public function description(): string
    {
        return 'قهوه‌ی ساده';
    }
}

/** تزئین‌گر پایه: خودش یک Coffee است و یک Coffee را در خود دارد */
abstract class CoffeeDecorator implements Coffee
{
    public function __construct(protected readonly Coffee $inner)
    {
    }
}

final class Milk extends CoffeeDecorator
{
    public function cost(): int
    {
        return $this->inner->cost() + 10_000; // لایه‌ی خودش را اضافه می‌کند
    }

    public function description(): string
    {
        return $this->inner->description() . ' + شیر';
    }
}

final class Caramel extends CoffeeDecorator
{
    public function cost(): int
    {
        return $this->inner->cost() + 15_000;
    }

    public function description(): string
    {
        return $this->inner->description() . ' + کارامل';
    }
}

// ---- چیدنِ لایه‌ها در زمان اجرا، مثل پیاز ----
$coffee = new SimpleCoffee();
echo $coffee->description(), ': ', $coffee->cost(), PHP_EOL;

$milky = new Milk($coffee);
echo $milky->description(), ': ', $milky->cost(), PHP_EOL;

$full = new Caramel(new Milk(new SimpleCoffee())); // شیر + کارامل
echo $full->description(), ': ', $full->cost(), PHP_EOL;
