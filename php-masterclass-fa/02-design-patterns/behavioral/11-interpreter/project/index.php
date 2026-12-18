<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: فیلتر جستجوی محصول برای فروشگاه.
 * کاربر عبارتی مثل `price>100000 AND stock>0` یا `brand:"سامسونگ" OR brand:"اپل"`
 * می‌نویسد؛ عبارت یک‌بار به درخت تجزیه (AST) تبدیل و بعد روی همه‌ی
 * محصولات تفسیر می‌شود — بدون eval و بدون SQL.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/Product.php';
require_once __DIR__ . '/Expression.php';
require_once __DIR__ . '/LiteralExpression.php';
require_once __DIR__ . '/FieldExpression.php';
require_once __DIR__ . '/ComparisonExpression.php';
require_once __DIR__ . '/AndExpression.php';
require_once __DIR__ . '/OrExpression.php';
require_once __DIR__ . '/QueryTokenizer.php';
require_once __DIR__ . '/QueryParser.php';
require_once __DIR__ . '/ProductFinder.php';

// موجودی فروشگاه لوازم جانبی
$products = [
    new Product('پایه‌ی نگهدارنده گوشی', 'انکر', 85_000, 12, 4.2),
    new Product('ماگ حرارتی Nano', 'اپل', 950_000, 3, 4.0),
    new Product('کیف چرمی آیفون', 'اپل', 1_200_000, 7, 4.8),
    new Product('پاوربانک 20000', 'انکر', 1_350_000, 25, 4.7),
    new Product('کیبورد مکانیکی K8', 'کی‌کرون', 1_850_000, 0, 4.4),
    new Product('هدفون بی‌سیم Galaxy Buds', 'سامسونگ', 2_450_000, 4, 4.6),
    new Product('ساعت هوشمند Galaxy Watch', 'سامسونگ', 5_900_000, 2, 4.5),
];

/** اجرای یک کوئری: نمایش عبارت، درخت تجزیه و محصولات منطبق */
function runQuery(ProductFinder $finder, string $query, int $total): void
{
    echo 'عبارت جستجو: ', $query, PHP_EOL;
    echo 'درخت تجزیه:', PHP_EOL;
    echo QueryParser::parse($query)->printTree();

    $matched = $finder->find($query);
    printf('محصولات منطبق (%d مورد از %d):%s', count($matched), $total, PHP_EOL);

    foreach ($matched as $i => $product) {
        printf(
            "  %d. %-30s | برند: %-10s | %s تومان | موجودی: %2d | امتیاز: %.1f%s",
            $i + 1,
            $product->title,
            $product->brand,
            number_format($product->price),
            $product->stock,
            $product->rating,
            PHP_EOL,
        );
    }

    echo PHP_EOL;
}

$finder = new ProductFinder($products);

echo 'فیلتر جستجوی محصول — زبان کوچکِ فروشگاه', PHP_EOL, PHP_EOL;

$total = count($products);
runQuery($finder, 'price>100000 AND stock>0', $total);
runQuery($finder, 'brand:"سامسونگ" OR brand:"اپل"', $total);
runQuery($finder, 'price<=1500000 AND rating>4.2', $total);
runQuery($finder, '(brand:"اپل" OR brand:"سامسونگ") AND price<2000000', $total);

// گرامر سخت‌گیر است: عبارت خراب، پیام فارسی واضح می‌دهد نه نتیجه‌ی خاموش
echo '=== نمونه‌ی عبارت نامعتبر ===', PHP_EOL;

try {
    QueryParser::parse('price>');
} catch (InvalidArgumentException $e) {
    echo 'خطای گرامری: ', $e->getMessage(), PHP_EOL;
}
