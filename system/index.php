<?php
/**
 * نقطه‌ی ورود وب (Front Controller)
 * --------------------------------------
 * در محیط واقعی (Apache/Nginx) همه‌ی درخواست‌ها به همین فایل می‌آیند.
 *
 * nginx:
 *   location / { try_files $uri /index.php?$query_string; }
 */

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$app = \App\Core\Application::create(__DIR__);
$app->registerProviders([\App\Providers\AppServiceProvider::class]);

// مسیرهای API — همان کنترلرهای دمو
$router = $app->get(\App\Core\Router::class);
$router->group('/api', function (\App\Core\Router $r): void {
    $r->get('/posts', [\App\Http\Controllers\PostApiController::class, 'index']);
    $r->get('/posts/{id:\d+}', [\App\Http\Controllers\PostApiController::class, 'show']);
    $r->post('/posts', [\App\Http\Controllers\PostApiController::class, 'store']);
    $r->get('/notifications', [\App\Http\Controllers\NotificationApiController::class, 'index']);
    $r->post('/notifications/{id:\d+}/read', [\App\Http\Controllers\NotificationApiController::class, 'markRead']);
}, [
    \App\Core\Middleware\SecurityHeadersMiddleware::class,
    \App\Core\Middleware\CorsMiddleware::class,
]);

$app->handle(\App\Core\Request::capture())->send();
