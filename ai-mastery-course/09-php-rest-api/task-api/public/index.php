<?php

// Front Controller: the ONLY PHP file the web server points at.
// فرانت کنترلر: تنها فایل PHP که وب‌سرور به آن اشاره می‌کند.

declare(strict_types=1);

// 1) PSR-4 autoloader for the Api\ namespace — no Composer needed.
// ۱) بارگذار خودکار PSR-4 برای فضای‌نام Api\ — بدون نیاز به Composer.
//    Api\Core\Router -> src/Core/Router.php
spl_autoload_register(static function (string $class): void {
    $prefix = 'Api\\';
    $baseDir = __DIR__ . '/../src/';

    if (!str_starts_with($class, $prefix)) {
        return; // not our class / کلاس ما نیست
    }

    $file = $baseDir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

// 2) Configuration constants: JWT_SECRET, JWT_TTL, DB_PATH, APP_ENV
// ۲) ثابت‌های پیکربندی: JWT_SECRET و JWT_TTL و DB_PATH و APP_ENV
require __DIR__ . '/../config/config.php';

use Api\Controllers\AuthController;
use Api\Controllers\HealthController;
use Api\Controllers\TaskController;
use Api\Core\Request;
use Api\Core\Response;
use Api\Core\Router;
use Api\Middleware\AuthMiddleware;

// 3) Route table: the whole API surface in one glance.
// ۳) جدول روت‌ها: کل سطح API در یک نگاه.
$router = new Router();
$router->get('/api/health', [HealthController::class, 'index']);
$router->post('/api/register', [AuthController::class, 'register']);
$router->post('/api/login', [AuthController::class, 'login']);
$router->get('/api/me', [AuthController::class, 'me'], [AuthMiddleware::class]);
$router->get('/api/tasks', [TaskController::class, 'index'], [AuthMiddleware::class]);
$router->post('/api/tasks', [TaskController::class, 'store'], [AuthMiddleware::class]);
$router->get('/api/tasks/{id}', [TaskController::class, 'show'], [AuthMiddleware::class]);
$router->put('/api/tasks/{id}', [TaskController::class, 'update'], [AuthMiddleware::class]);
$router->delete('/api/tasks/{id}', [TaskController::class, 'destroy'], [AuthMiddleware::class]);

// 4) Dispatch with global error handling: no stack trace ever leaks out.
// ۴) اجرا با مدیریت خطای سراسری: هیچ stack trace بیرون نمی‌ریزد.
try {
    $router->dispatch(Request::capture());
} catch (JsonException $e) {
    Response::badRequest('Invalid JSON body: ' . $e->getMessage())->send();
} catch (Throwable $e) {
    error_log('[task-api] ' . $e->getMessage());
    $message = APP_ENV === 'development' ? $e->getMessage() : 'Internal server error.';
    Response::json(['error' => ['code' => 'INTERNAL_ERROR', 'message' => $message]], 500)->send();
}
