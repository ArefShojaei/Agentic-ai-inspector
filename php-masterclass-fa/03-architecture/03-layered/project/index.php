<?php

declare(strict_types=1);

/**
 * نقطه‌ی ورود — «ریشه‌ی ترکیب» (Composition Root):
 * تنها جایی که می‌دانیم پیاده‌سازیِ هر قرارداد چیست و لایه‌ها را به هم می‌دوزد.
 * یک نشست کاربر را شبیه‌سازی می‌کنیم: فهرست، دو بار افزودن به سبد،
 * نمایش سبد، ثبت سفارش، سبد خالیِ بعد از سفارش و یک خطای دامنه.
 */

require_once __DIR__ . '/Domain/Book.php';
require_once __DIR__ . '/Domain/Cart.php';
require_once __DIR__ . '/Domain/Order.php';
require_once __DIR__ . '/Domain/BookNotFoundException.php';
require_once __DIR__ . '/Domain/BookRepository.php';
require_once __DIR__ . '/Domain/OrderRepository.php';
require_once __DIR__ . '/Application/ListBooksService.php';
require_once __DIR__ . '/Application/AddToCartService.php';
require_once __DIR__ . '/Application/PlaceOrderService.php';
require_once __DIR__ . '/Infrastructure/InMemoryBookRepository.php';
require_once __DIR__ . '/Infrastructure/JsonOrderRepository.php';
require_once __DIR__ . '/Presentation/BookShopController.php';

// ---- بستن لایه‌ها: فقط همین‌جا پیاده‌سازی‌ها انتخاب می‌شوند ----
$bookRepo = new InMemoryBookRepository();                          // زیرساخت
$orderRepo = new JsonOrderRepository(__DIR__ . '/data/orders.json'); // زیرساخت

$controller = new BookShopController(
    new ListBooksService($bookRepo),      // Application، وابسته به «قرارداد» دامنه
    new AddToCartService($bookRepo),
    new PlaceOrderService($orderRepo),
);

$cart = new Cart(); // state دامنه؛ در اپ واقعی در session زندگی می‌کند

// ---- شبیه‌سازی نشست کاربر ----
echo '══════════════════════════════════════════════════════' . PHP_EOL;
echo ' فروشگاه کتاب با معماری لایه‌ای (۴ لایه)' . PHP_EOL;
echo ' سفارش‌های ذخیره‌شده تا این لحظه: ' . $orderRepo->count() . PHP_EOL;
echo '══════════════════════════════════════════════════════' . PHP_EOL . PHP_EOL;

$controller->home();
$controller->addToCart($cart, 2);
$controller->addToCart($cart, 4);
$controller->cart($cart);
$controller->checkout($cart);
$controller->cart($cart);       // بعد از ثبت سفارش باید خالی باشد
$controller->addToCart($cart, 99); // خطای دامنه: کتاب ناموجود

echo PHP_EOL . 'ℹ️ سفارش در data/orders.json ماندگار شد؛ اجرای دوباره شمارش را ادامه می‌دهد.' . PHP_EOL;
echo '✅ پایان شبیه‌سازی — جریان: Presentation → Application → Domain ← Infrastructure' . PHP_EOL;
