<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: قهوه‌خانه با قیمت‌گذاری لایه‌ای (Decorator)
 * افزودنی‌ها هر کدام یک لایه‌اند و در زمانِ سفارش روی نوشیدنی پیچیده می‌شوند.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/Drink.php';
require_once __DIR__ . '/BaseDrinks.php';
require_once __DIR__ . '/Toppings.php';

/** چاپ فاکتور یک سفارش */
function receipt(string $customer, Drink $drink): void
{
    echo "سفارش {$customer}:", PHP_EOL;
    foreach ($drink->layers() as $i => $layer) {
        echo '  ', $i + 1, '. ', $layer, PHP_EOL;
    }
    echo '  → ', $drink->description(), ' — جمع: ', number_format($drink->cost()), ' تومان', PHP_EOL, PHP_EOL;
}

echo "══════ ۱) سفارش ساده (فقط هسته) ══════", PHP_EOL;
receipt('زهرا', new Espresso());

echo "══════ ۲) ترکیب دو لایه ══════", PHP_EOL;
receipt('امیر', new Milk(new TurkishCoffee()));

echo "══════ ۳) لایه‌های زیاد — همان دو کلاس، ترتیب دلخواه ══════", PHP_EOL;
receipt('سارا', new WhippedCream(new Caramel(new Milk(new Espresso()))));
receipt('رضا', new ExtraShot(new Milk(new Espresso())));

echo "══════ ۴) افزودنی جدید بدون تغییر کد موجود ══════", PHP_EOL;
final class IceCream extends DrinkDecorator
{
    public const string LAYER_NAME = 'بستنی';

    public function cost(): int
    {
        return $this->inner->cost() + 25_000;
    }

    public function description(): string
    {
        return $this->inner->description() . ' + بستنی';
    }
}

receipt('مهناز', new IceCream(new Caramel(new TurkishCoffee())));

echo '✔ هر افزودنی یک کلاس مستقل است؛ ترکیب‌ها در زمان سفارش ساخته می‌شوند و افزودنی جدید هیچ فایل قبلی را تغییر نمی‌دهد.', PHP_EOL;
