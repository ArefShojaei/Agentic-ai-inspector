<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: مرتب‌سازی و جستجوی محصول با راهبردهای قابل‌تعویض.
 * همان کاتالوگ، با راهبردهای مختلف خروجی‌های متفاوت می‌دهد.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/Product.php';
require_once __DIR__ . '/SortStrategies.php';
require_once __DIR__ . '/SearchStrategies.php';
require_once __DIR__ . '/ProductCatalog.php';

$catalog = new ProductCatalog([
    new Product('کتاب Clean Code', 450_000, 4.8, 90),
    new Product('ماگ قهوه', 180_000, 3.9, 5),
    new Product('کیبورد مکانیکی', 2_900_000, 4.5, 30),
    new Product('ماگ سفر', 220_000, 4.7, 2),
    new Product('کتاب The Pragmatic Programmer', 520_000, 4.9, 60),
]);

/** نمایش فهرست محصول با عنوان راهبردها */
function show(ProductCatalog $catalog, SortStrategy $sort, SearchStrategy $search, string $title): void
{
    echo "=== {$title} ===", PHP_EOL;
    echo 'جستجو: ', $search->label(), ' | مرتب‌سازی: ', $sort->label(), PHP_EOL;

    foreach ($catalog->list($search) as $i => $product) {
        printf(
            "  %d. %-28s %s تومان | امتیاز %.1f | %d روز پیش%s",
            $i + 1,
            $product->title,
            number_format($product->price),
            $product->rating,
            $product->ageDays,
            PHP_EOL,
        );
    }
    echo PHP_EOL;
}

// همان کاتالوگ، چهار ترکیب مختلف از راهبردها
show($catalog, new PriceSortStrategy(), new KeywordSearchStrategy('کتاب'), 'کتاب‌ها — ارزان‌ترین اول');
show($catalog, new PriceSortStrategy(descending: true), new PriceRangeSearchStrategy(150_000, 600_000), 'ارزان‌ها — گران‌ترین اول');
show($catalog, new RatingSortStrategy(), new KeywordSearchStrategy('ماگ'), 'ماگ‌ها — بالاترین امتیاز اول');

// تعویض راهبرد در زمان اجرا روی همان شیء کاتالوگ
echo '=== تعویض راهبرد در زمان اجرا ===', PHP_EOL;
$catalog->setSortStrategy(new NewestSortStrategy());
show($catalog, new NewestSortStrategy(), new PriceRangeSearchStrategy(0, 10_000_000), 'همه — جدیدترین اول');
