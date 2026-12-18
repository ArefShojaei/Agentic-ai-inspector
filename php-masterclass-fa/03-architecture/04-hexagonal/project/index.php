<?php

declare(strict_types=1);

/**
 * نقطه‌ی ورود — ریشه‌ی ترکیب (Composition Root).
 * معماری شش‌ضلعی را در سه پرده نشان می‌دهیم:
 *
 *   پرده‌ی ۱: هسته + آداپتور حافظه‌ای (InMemory) → اجرا با CLI
 *   پرده‌ی ۲: همان هسته با آداپتور فایل JSON → همان CLI، منبع داده دیگر
 *   پرده‌ی ۳: آداپتور وب روی همان هسته → همان منطق، رابط دیگر
 *
 * نکته‌ی کلیدی: در تمام پرده‌ها هیچ خطی از Core/ عوض نمی‌شود؛
 * فقط «سیم‌کشیِ» آداپتورها در همین فایل تغییر می‌کند.
 */

require_once __DIR__ . '/Core/Book.php';
require_once __DIR__ . '/Core/Cart.php';
require_once __DIR__ . '/Core/Order.php';
require_once __DIR__ . '/Core/BookNotFoundException.php';
require_once __DIR__ . '/Core/BookShopService.php';
require_once __DIR__ . '/Core/Port/BookCatalog.php';
require_once __DIR__ . '/Core/Port/OrderRepository.php';
require_once __DIR__ . '/Adapter/Out/InMemoryBookRepository.php';
require_once __DIR__ . '/Adapter/Out/JsonBookRepository.php';
require_once __DIR__ . '/Adapter/Out/InMemoryOrderRepository.php';
require_once __DIR__ . '/Adapter/In/CliAdapter.php';
require_once __DIR__ . '/Adapter/In/WebAdapter.php';

echo '══════════════════════════════════════════════════════' . PHP_EOL;
echo ' 🔷 فروشگاه کتاب با معماری شش‌ضلعی (پورت‌ها و آداپتورها)' . PHP_EOL;
echo '══════════════════════════════════════════════════════' . PHP_EOL;

// ════════ پرده‌ی ۱: هسته + آداپتور خروجی «حافظه» + آداپتور ورودی CLI ════════
$memoryCore = new BookShopService(
    new InMemoryBookRepository(),
    new InMemoryOrderRepository(),
);

(new CliAdapter($memoryCore))->run(new Cart(), 2, 3);

// ════════ پرده‌ی ۲: همان CLI، اما کاتالوگ از فایل JSON می‌آید ════════
$jsonCore = new BookShopService(
    new JsonBookRepository(__DIR__ . '/data/books.json'),
    new InMemoryOrderRepository(),
);

(new CliAdapter($jsonCore))->run(new Cart(), 4, 99, 6);

// ════════ پرده‌ی ۳: آداپتور وب روی همان هسته‌ی JSON ════════
$web = new WebAdapter($jsonCore);

echo PHP_EOL . '──── 🌐 آداپتور ورودی: وب (شبیه‌سازی‌شده) ' . str_repeat('─', 22) . PHP_EOL;
echo '↳ پاسخ صفحه‌ی کاتالوگ:' . PHP_EOL . PHP_EOL;
echo $web->catalogPage() . PHP_EOL . PHP_EOL;
echo '↳ پاسخ جریان خرید:' . PHP_EOL . PHP_EOL;
echo $web->checkoutFlow(new Cart(), 5, 6) . PHP_EOL;

echo PHP_EOL . '✅ نتیجه: هر سه پرده روی «یک هسته» اجرا شدند؛' . PHP_EOL
    . '   تعویض آداپتورها (حافظه/JSON/CLI/Web) هیچ خطی از Core را تغییر نداد.' . PHP_EOL;
