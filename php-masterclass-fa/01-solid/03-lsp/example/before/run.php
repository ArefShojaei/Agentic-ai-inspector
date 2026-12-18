<?php

declare(strict_types=1);

require_once __DIR__ . '/Bird.php';
require_once __DIR__ . '/Sparrow.php';
require_once __DIR__ . '/Penguin.php';

echo "=== دموی «قبل»: پنگوئنی که قرارداد پرنده را می‌شکند ===" . PHP_EOL . PHP_EOL;

/** @var array<int, Bird> $birds */
$birds = [
    new Sparrow('گنجشکِ حیاط'),
    new Penguin('پنگوئنِ باغ‌وحش'),
    new Sparrow('گنجشکِ پشت‌بام'),
];

// کد زیر فقط با والد (Bird) کار می‌کند و فرض می‌کند fly امن است
foreach ($birds as $bird) {
    echo $bird->eat() . PHP_EOL;
    try {
        echo $bird->fly() . PHP_EOL;
    } catch (LogicException $e) {
        echo '✘ خطا در وسط حلقه: ' . $e->getMessage() . PHP_EOL;
    }
}

echo PHP_EOL;
echo 'درد: کدی که با «مادر» (Bird) نوشته شده، دیگر نمی‌تواند امن با «فرزندان» کار کند؛' . PHP_EOL;
echo 'مجبوریم همه‌جا try/catch یا instanceof بگذاریم — پلیمورفیسم از دست رفت.' . PHP_EOL;
