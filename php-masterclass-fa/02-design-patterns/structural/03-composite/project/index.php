<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: منوی رستوران با دسته‌بندی درختی + محاسبه‌ی قیمت سبد
 * مشتری بدون دانستن «دسته است یا غذا» قیمت و رندر می‌گیرد.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/MenuComponent.php';
require_once __DIR__ . '/Dish.php';
require_once __DIR__ . '/MenuCategory.php';

// ---- ساخت منوی کامل: دسته‌های تودرتو ----
$menu = (new MenuCategory('منوی رستوران زاگرس'))
    ->add(
        (new MenuCategory('پیش‌غذا'))
            ->add(new Dish('کشک بادمجان', 85_000))
            ->add(new Dish('سالاد شیرازی', 60_000))
    )
    ->add(
        (new MenuCategory('غذاهای اصلی'))
            ->add(new Dish('کوبیده کوبیده', 245_000))
            ->add(
                (new MenuCategory('خانواده'))
                    ->add(new Dish('چلو کباب خانواده (۴ نفره)', 890_000))
                    ->add(new Dish('خانواده‌ی گیاهی', 750_000))
            )
    )
    ->add(new Dish('نوشابه', 25_000));

echo "══════ ۱) منوی کامل (رندر بازگشتی، بدون if روی نوع) ══════", PHP_EOL;
echo $menu->render(), PHP_EOL;
echo 'قیمت کل منو (جمع همه‌ی برگ‌ها از ریشه): ', number_format($menu->price()), ' تومان', PHP_EOL;

echo PHP_EOL, "══════ ۲) سبد خرید: همان رفتار برای دسته و آیتم ══════", PHP_EOL;
/** @param array<MenuComponent> $items */
function printBasket(array $items): void
{
    $total = 0;

    // 🔑 حلقه‌ی مشتری اصلاً نمی‌پرسد برگ است یا شاخه
    foreach ($items as $item) {
        echo '  • ', $item->name(), ' → ', number_format($item->price()), ' تومان',
            ($item->isLeaf() ? ' (تک‌آیتم)' : ' (دسته — جمعِ داخلش)'), PHP_EOL;
        $total += $item->price();
    }

    echo '  جمع سبد: ', number_format($total), ' تومان', PHP_EOL;
}

printBasket([
    new Dish('کوبیده کوبیده', 245_000),
    (new MenuCategory('پیش‌غذای کامل'))        // «کامل» برای یک نفر = کل دسته‌ی پیش‌غذا
        ->add(new Dish('کشک بادمجان', 85_000))
        ->add(new Dish('سالاد شیرازی', 60_000)),
    (new MenuCategory('بسته‌ی خانواده'))
        ->add(new Dish('چلو کباب خانواده (۴ نفره)', 890_000))
        ->add(new Dish('نوشابه × ۴', 100_000)),
]);

echo PHP_EOL, '✔ MenuComponent یکسان: render و price روی برگ و شاخه بدون isinstance/if کار می‌کنند؛ دسته‌ی تودرتو هم که اضافه شود همین حلقه هنوز درست است.', PHP_EOL;
