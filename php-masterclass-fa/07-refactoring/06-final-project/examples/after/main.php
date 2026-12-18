<?php

declare(strict_types=1);

// نقطه‌ی ورود نسخه‌ی «بعد» — همان سناریوی ثابتِ نسخه‌ی قبل
require_once __DIR__ . '/Domain/Book.php';
require_once __DIR__ . '/Domain/BookRepository.php';
require_once __DIR__ . '/Service/InventoryService.php';
require_once __DIR__ . '/Console/ConsoleWriter.php';
require_once __DIR__ . '/Console/ConsoleApp.php';

use BookWarehouse\Console\ConsoleApp;
use BookWarehouse\Console\ConsoleWriter;
use BookWarehouse\Domain\BookRepository;
use BookWarehouse\Service\InventoryService;

echo "── سیستم مدیریت انبار کتاب ──\n\n";

$app = new ConsoleApp(
    new InventoryService(new BookRepository()),
    new ConsoleWriter()
);

$commands = [
    ['add', ['title' => 'مردی به نام او', 'isbn' => '978-600-119-112-9', 'price' => 95000, 'qty' => 3, 'category' => 'رمان']],
    ['add', ['title' => 'خوکداری و پرورش آن', 'isbn' => '978-600-119-113-6', 'price' => 120000, 'qty' => 10, 'category' => 'طنز']],
    ['add', ['title' => 'صد سال تنهایی', 'isbn' => '978-600-119-114-3', 'price' => 150000, 'qty' => 12, 'category' => 'رمان']],
    ['add', ['title' => 'بوف کور', 'isbn' => '978-600-119-115-0', 'price' => 70000, 'qty' => 2, 'category' => 'شعر']],
    // کتاب تکراری → خطا
    ['add', ['title' => 'صد سال تنهایی', 'isbn' => '978-600-119-114-3', 'price' => 150000, 'qty' => 5]],
    // قیمت نامعتبر → خطا
    ['add', ['title' => 'کلیدر', 'isbn' => '978-600-119-116-7', 'price' => -5000, 'qty' => 4]],
    // فروش موفق
    ['sell', ['isbn' => '978-600-119-113-6', 'qty' => 2]],
    // موجودی کافی نیست → خطا
    ['sell', ['isbn' => '978-600-119-115-0', 'qty' => 20]],
    // کتاب وجود ندارد → خطا
    ['sell', ['isbn' => '978-000-000-000-0', 'qty' => 1]],
    // جستجو
    ['search', ['term' => 'نا']],
    ['search', ['term' => 'و']],
    // گزارش‌ها
    ['low-stock', []],
    ['stats', []],
    // دستور ناشناخته
    ['restock', []],
];

foreach ($commands as [$command, $args]) {
    echo $app->run($command, $args) . "\n";
}
