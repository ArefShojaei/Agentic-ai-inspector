<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: کارخانه‌ی ساخت اتصال ذخیره‌سازی
 * شبیه‌سازی سه محیط واقعی (تولید / کش / محیط دمو) که هر کدام تنظیمات خودشان را دارند.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/StorageConnection.php';
require_once __DIR__ . '/MySqlConnection.php';
require_once __DIR__ . '/RedisConnection.php';
require_once __DIR__ . '/FileStorage.php';
require_once __DIR__ . '/StorageFactory.php';

echo "══════ سناریو ۱: محیط تولید (MySQL) ══════", PHP_EOL;
$production = StorageFactory::create([
    'driver'   => 'mysql',
    'host'     => 'db.example.ir',
    'database' => 'shop',
    'username' => 'shop_user',
]);
echo $production->describe(), PHP_EOL;
echo $production->save('order:1001', 'پیکان — ۲ عدد'), PHP_EOL;
echo 'خواندن «order:1001» → ', $production->load('order:1001'), PHP_EOL;

echo PHP_EOL, "══════ سناریو ۲: لایه‌ی کش (Redis) ══════", PHP_EOL;
$cache = StorageFactory::create([
    'driver' => 'redis',
    'host'   => 'cache.internal',
    'port'   => 6380,
]);
echo $cache->describe(), PHP_EOL;
echo $cache->save('session:abc', 'کاربر: زهرا'), PHP_EOL;
echo $cache->save('rate_limit:api', '۴۲ درخواست'), PHP_EOL;

echo PHP_EOL, "══════ سناریو ۳: محیط دمو (File) ══════", PHP_EOL;
$demo = StorageFactory::create([
    'driver'    => 'file',
    'directory' => __DIR__,
]);
echo $demo->describe(), PHP_EOL;
echo $demo->save('license', 'DEMO-2026'), PHP_EOL;
echo 'خواندن «license» → ', $demo->load('license'), PHP_EOL;

echo PHP_EOL, "══════ سناریو ۴: درایور ناشناخته (خطای کنترل‌شده) ══════", PHP_EOL;
try {
    StorageFactory::create(['driver' => 'mongodb']);
} catch (InvalidArgumentException $e) {
    echo 'خطا: ', $e->getMessage(), PHP_EOL;
}

echo PHP_EOL, '✔ کد مشتری در تمام سناریوها فقط StorageFactory::create() را صدا زد.', PHP_EOL;
