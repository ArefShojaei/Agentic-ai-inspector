<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: Query Builder مینیمال با الگوی Builder
 * از گام‌های ساده تا کوئری کامل + دو دستورالعمل آماده‌ی Director
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/QueryBuilder.php';
require_once __DIR__ . '/ReportDirector.php';

echo "══════ ۱) ساده‌ترین کوئری: همه‌ی ستون‌ها ══════", PHP_EOL;
$all = (new QueryBuilder())->from('users')->build();
echo $all->toSql(), PHP_EOL;

echo PHP_EOL, "══════ ۲) کوئری کامل گام‌به‌گام ══════", PHP_EOL;
$complex = (new QueryBuilder())
    ->select('id', 'title', 'price')
    ->from('products')
    ->where('category', '=', 'books')
    ->where('price', '<=', '250000')
    ->where('title', 'LIKE', '%PHP%')
    ->orderBy('price', 'ASC')
    ->orderBy('title', 'DESC')
    ->limit(20)
    ->build();
echo $complex->toSql(), PHP_EOL;

echo PHP_EOL, "══════ ۳) Director: دستورالعمل‌های پرتکرار ══════", PHP_EOL;
$director = new ReportDirector();
echo $director->topCustomers('تهران')->toSql(), PHP_EOL;
echo $director->latestProducts('mobile', count: 3)->toSql(), PHP_EOL;

echo PHP_EOL, "══════ ۴) اعتبارسنجی‌های build ══════", PHP_EOL;
$cases = [
    'بدون FROM' => fn () => (new QueryBuilder())->select('id')->build(),
    'عملگر نامعتبر' => fn () => (new QueryBuilder())->from('users')->where('id', 'OR DIE', '1'),
    'LIMIT صفر' => fn () => (new QueryBuilder())->from('users')->limit(0),
];

foreach ($cases as $title => $case) {
    try {
        $case();
    } catch (InvalidArgumentException | RuntimeException $e) {
        echo "{$title} → خطا: ", $e->getMessage(), PHP_EOL;
    }
}

echo PHP_EOL, "══════ ۵) تولید تکرار-safe (readonly) ══════", PHP_EOL;
$once = $director->topCustomers('شیراز');
echo 'اولین اجرا: ', $once->toSql(), PHP_EOL;
echo 'همان شیء دوباره: ', $once->toSql(), PHP_EOL;
echo '✔ محصول readonly است؛ SQL هر بار یکسان تولید می‌شود و بعد از build چیزی تغییر نمی‌کند.', PHP_EOL;
