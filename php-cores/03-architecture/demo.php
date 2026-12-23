<?php

declare(strict_types=1);

/**
 * هسته ۳ — Architecture: اجرای دمو (شبیه‌سازی چرخهٔ request بدون وب‌سرور)
 * اجرا:  php demo.php
 */

require __DIR__ . '/src/Container.php';
require __DIR__ . '/src/Http.php';
require __DIR__ . '/src/Router.php';
require __DIR__ . '/src/Pipeline.php';
require __DIR__ . '/src/Kernel.php';
require __DIR__ . '/src/OrderFeature.php';

use Cores\Architecture\{
    Container, InMemoryOrderRepository, Kernel, OrderController,
    OrderRepository, Request, Response, Router,
};

echo '== 1) بوت‌استرپ: همان چیزی که bootstrap/app.php لاراول می‌کند ==' . PHP_EOL . PHP_EOL;

$container = new Container();

// قرارداد → پیاده‌سازی (قابل تعویض در تست با fake repository)
$container->singleton(OrderRepository::class, InMemoryOrderRepository::class);

$router = new Router();
$router->get('/orders/{id}', [OrderController::class, 'show']);
$router->post('/orders',    [OrderController::class, 'store']);
$router->get('/health',     [OrderController::class, 'health']);

$kernel = new Kernel($container, $router);

echo '== 2) Middleware: زمان‌سنج + لاگ (pipeline پیازی) ==' . PHP_EOL . PHP_EOL;

$middleware = [
    // لایهٔ اول: لاگ ورود
    function (Request $req, callable $next): Response {
        printf("  [log] request: %s %s%s", $req->method, $req->path, PHP_EOL);

        return $next($req);
    },

    // لایهٔ دوم: زمان‌سنج — بعد از پاسخ هم کار می‌کند
    function (Request $req, callable $next): Response {
        $start  = microtime(true);
        $result = $next($req);

        printf('  [timer] %.2f ms%s', (microtime(true) - $start) * 1000, PHP_EOL);

        return $result;
    },
];

echo '== 3) اجرای request ها ==' . PHP_EOL;

$requests = [
    Request::create('GET', '/orders/100'),
    Request::create('POST', '/orders', [], ['customer' => 'Ali', 'total' => 99000]),
    Request::create('GET', '/orders/999'),   // 404 از route نیست — از service
    Request::create('GET', '/nope'),         // 404 از router + Exception
];

foreach ($requests as $request) {
    echo PHP_EOL . "→ {$request->method} {$request->path}" . PHP_EOL;

    try {
        $kernel->handle($request, $middleware)->send();
    } catch (RuntimeException $e) {
        echo '  [404] ' . $e->getMessage() . PHP_EOL;
    }
}

echo PHP_EOL . '== 4) قدرت Container: تزریق زنجیره‌ای ==';
echo PHP_EOL . 'OrderController → OrderService → OrderRepository همگی خودکار ساخته شدند' . PHP_EOL;
