<?php

declare(strict_types=1);

require_once __DIR__ . '/UserController.php';
require_once __DIR__ . '/MySQLDatabase.php';
require_once __DIR__ . '/PostgreSQLDatabase.php';

echo "=== دموی «بعد»: تزریق وابستگی + انتزاع ===" . PHP_EOL . PHP_EOL;

// سناریوی ۱: زیرساخت MySQL — بدون دست‌زدن به کلاس‌های قبلی
$mysqlController = new UserController(new UserRepository(new MySQLDatabase()));
echo 'سناریوی ۱: ' . $mysqlController->showProfile(7) . PHP_EOL;

// سناریوی ۲: تعویض به PostgreSQL فقط با تعویضِ همان «قطعه» در نقطه‌ی ترکیب
$pgsqlController = new UserController(new UserRepository(new PostgreSQLDatabase()));
echo 'سناریوی ۲: ' . $pgsqlController->showProfile(7) . PHP_EOL;

echo PHP_EOL;
echo 'UserController و UserRepository حتی نمی‌دانند دیتابیس واقعی چیست؛' . PHP_EOL;
echo 'و همین بی‌اطلاعی، برای تست هم طلاست: یک FakeDatabase بسازید و همین کنترلر را تست کنید.' . PHP_EOL;
