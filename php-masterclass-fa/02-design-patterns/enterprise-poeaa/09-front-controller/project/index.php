<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: مینی‌فریم‌ورک با Front Controller.
 * همه‌ی درخواست‌ها از یک نقطه عبور می‌کنند؛ در واقعیت: index.php + وب‌سرور.
 * اجرا: /home/z/tools/php project/index.php [/users/3]
 */

spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/src/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

// ---------- تعریف مسیرها (در واقعیت: routes.php) ----------
$router = new Router();
$router->add('GET', '/', HomeController::class, 'index');
$router->add('GET', '/about', HomeController::class, 'about');
$router->add('GET', '/users/{id}', UserController::class, 'show');

$front = new FrontController($router);

echo "=== الگوی Front Controller — مینی‌فریم‌ورک ===\n\n";

/** شبیه‌سازی یک درخواست و چاپ پاسخ */
$dispatch = static function (string $method, string $path) use ($front): void {
    $response = $front->handle(new Request($method, $path));
    $status = $response->status === 200 ? 'OK' : "ERROR {$response->status}";
    echo "GET {$path}\n   [{$status}] {$response->body}\n\n";
};

// اگر مسیر از خط فرمان آمد فقط همان را اجرا کن
$inputPath = $argv[1] ?? null;
if ($inputPath !== null) {
    $dispatch('GET', $inputPath);

    return;
}

// در غیر این صورت چند درخواست نمونه را شبیه‌سازی کن
echo "۱) چند درخواست نمونه از طریق همان نقطه‌ی ورود واحد:\n\n";
$dispatch('GET', '/');
$dispatch('GET', '/about');
$dispatch('GET', '/users/3');
$dispatch('GET', '/users/99');
$dispatch('GET', '/unknown-page');

echo "۲) نکته: «php project/index.php /users/2» هم همین نقطه‌ی ورود را صدا می‌زند:\n";
$dispatch('GET', '/users/2');
