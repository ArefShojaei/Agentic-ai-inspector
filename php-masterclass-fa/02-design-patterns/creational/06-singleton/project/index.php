<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: Logger و Config تک‌نمونه با شمارش نمونه‌ها
 * سه ماژول مستقل از نمونه‌ها استفاده می‌کنند و شمارنده‌ها اثبات می‌کنند فقط «یک» نمونه ساخته شده.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/Config.php';
require_once __DIR__ . '/services.php';

echo "══════ ۱) قبل از هر استفاده ══════", PHP_EOL;
echo 'تعداد نمونه‌ی Logger: ', Logger::$instances, ' | Config: ', Config::$instances, PHP_EOL;

echo PHP_EOL, "══════ ۲) اجرای سه ماژول مستقل ══════", PHP_EOL;
$config = Config::getInstance();
echo 'نام برنامه (از Config): ', (string) $config->get('app_name'), PHP_EOL;

$orderService = new OrderService();
$orderService->placeOrder('کتاب الگوهای طراحی', 2);
$orderService->placeOrder('لپ‌تاپ', 80);   // بالای سقف سبد — خطا لاگ می‌شود

$paymentService = new PaymentService();
$paymentService->charge(1_250_000);

echo PHP_EOL, "══════ ۳) شمارش نمونه‌ها پس از همه‌ی استفاده‌ها ══════", PHP_EOL;
echo 'تعداد نمونه‌ی Logger: ', Logger::$instances, ' | Config: ', Config::$instances, PHP_EOL;

$a = Logger::getInstance();
$b = Logger::getInstance();
echo 'دو فراخوانی getInstance یک نمونه‌اند؟ ', ($a === $b ? 'بله (=== برقرار)' : 'نه!'), PHP_EOL;

echo PHP_EOL, "══════ ۴) لاگ‌های جمع‌شده در همان یک نمونه ══════", PHP_EOL;
$a->printAll();

echo PHP_EOL, "══════ ۵) سعی در دورزدن الگو ══════", PHP_EOL;
try {
    $copy = clone $a;
    echo 'clone شد (نباید اینجا می‌رسیدیم)', PHP_EOL;
} catch (Error) {
    // __clone به‌صورت private است؛ clone از بیرون خطای PHP می‌دهد — همان که می‌خواستیم
    echo '✔ clone از بیرون کلاس ممکن نیست (متد __clone خصوصی است)', PHP_EOL;
}

echo PHP_EOL, '⚠️ توجه: این الگو را با شناخت معایبش استفاده کن — تست‌پذیری و حالت سراسری را در README بخوان؛ جایگزین مدرن‌تر، تزریق وابستگی (DI) است.', PHP_EOL;
