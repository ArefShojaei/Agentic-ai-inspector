<?php

declare(strict_types=1);

/**
 * نقطه‌ی ورود پروژه — Front Controller.
 * در اپ وب واقعی، وب‌سرور (از طریق index.php) درخواست را به همین روتر می‌رساند؛
 * اینجا برای آموزش، یک «نشست مرورگر» را در CLI شبیه‌سازی می‌کنیم:
 * چند درخواست پشت‌سرهم به همان روتر زده می‌شود و HTML رندرشده چاپ می‌شود.
 * سبد خرید بین درخواست‌ها مشترک است (نقش session).
 */

require_once __DIR__ . '/Models/Book.php';
require_once __DIR__ . '/Models/BookRepository.php';
require_once __DIR__ . '/Models/Cart.php';
require_once __DIR__ . '/Models/Order.php';
require_once __DIR__ . '/Core/Router.php';
require_once __DIR__ . '/Core/View.php';
require_once __DIR__ . '/Controllers/BookController.php';
require_once __DIR__ . '/Controllers/OrderController.php';

// ---- بوت‌استرَپ: ساخت و تزریق وابستگی‌ها (بدون کانتینر، دستی) ----
$books = new BookRepository();
$cart = new Cart();
$view = new View(__DIR__ . '/Views');

$bookController = new BookController($books, $cart, $view);
$orderController = new OrderController($cart, $view);

// ---- تعریف مسیرها: هر مسیر به یک اکشن از یک کنترلر وصل است ----
$router = new Router();
$router->get('/', $bookController->index(...));                  // first-class callable
$router->get('/book/{id}', $bookController->show(...));
$router->post('/cart/add/{id}', $bookController->addToCart(...));
$router->get('/cart', $bookController->cart(...));
$router->post('/checkout', $orderController->checkout(...));

$render404 = fn (): string => $view->render('errors/404', ['title' => 'پیدا نشد']);

// ---- شبیه‌سازی یک نشست مرورگر: کاربر سایت را می‌گردد و خرید می‌کند ----
$session = [
    ['GET', '/'],
    ['GET', '/book/2'],
    ['POST', '/cart/add/2'],
    ['POST', '/cart/add/4'],
    ['GET', '/cart'],
    ['POST', '/checkout'],
    ['GET', '/cart'],    // بعد از ثبت سفارش، سبد باید خالی باشد
    ['GET', '/book/99'], // کتابی که وجود ندارد → 404
];

echo "══════════════════════════════════════════════════════════" . PHP_EOL;
echo ' 🛒  شبیه‌سازی فروشگاه کتاب با MVC — ' . count($session) . ' درخواست HTTP' . PHP_EOL;
echo "══════════════════════════════════════════════════════════" . PHP_EOL;

foreach ($session as [$method, $uri]) {
    echo PHP_EOL . "──────────────────▶ درخواست: {$method} {$uri}" . PHP_EOL;
    echo '↳ پاسخ (HTML رندرشده):' . PHP_EOL . PHP_EOL;
    echo $router->dispatch($method, $uri, $render404) . PHP_EOL;
}

echo PHP_EOL . '✅ پایان شبیه‌سازی — همه‌ی درخواست‌ها با موفقیت dispatch شدند.' . PHP_EOL;
