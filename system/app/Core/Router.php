<?php

/**
 * سیستم مسیریابی (Routing System)
 * ----------------------------------
 * نقشه‌ی «این مسیر → این کنترلر» را نگه می‌دارد.
 *
 * استفاده:
 *   $router->get('/posts/{id}', [PostController::class, 'show']);
 *   $router->post('/posts', [PostController::class, 'store']);
 *   $router->group('/api', function ($router) { ... }, [AuthMiddleware::class]);
 *
 * پشتیبانی از:
 *   - متدهای GET/POST/PUT/PATCH/DELETE
 *   - پارامترهای مسیر {id} با regex دلخواه {id:\d+}
 *   - گروه‌بندی مسیرها با پیشوند و میدل‌ویر مشترک
 *   - نام‌گذاری مسیرها و تولید URL با route('posts.show', ['id' => 5])
 *
 * نکته‌ی الگوریتمی:
 *   مسیرها به regex تبدیل می‌شوند؛ {id} به (?P<id>[^/]+) تبدیل و با preg_match تطبیق داده می‌شود.
 */

declare(strict_types=1);

namespace App\Core;

use Closure;
use RuntimeException;

final class Router
{
    /** همه‌ی مسیرهای ثبت‌شده */
    private array $routes = [];

    /** مسیرهای نام‌دار برای تولید URL: name => route */
    private array $named = [];

    /** پیشوندهای فعال هنگام ثبت (برای گروه‌ها) */
    private array $groupStack = [];

    /**
     * ثبت یک مسیر.
     * @param string $method متد HTTP (GET, POST, ...)
     * @param string $path الگوی مسیر مثل /posts/{id}
     * @param mixed $action [Controller::class, 'method'] یا Closure
     * @param string|null $name نام اختیاری مسیر
     */
    public function add(string $method, string $path, mixed $action, ?string $name = null): void
    {
        $path = $this->applyGroupPrefix($path);
        $middleware = $this->currentGroupMiddleware();

        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => '/' . trim($path, '/'),
            'action' => $action,
            'name' => $name,
            'middleware' => $middleware,
        ];

        if ($name !== null) {
            $this->named[$name] = &$this->routes[count($this->routes) - 1];
        }
    }

    public function get(string $path, mixed $action, ?string $name = null): void
    {
        $this->add('GET', $path, $action, $name);
    }

    public function post(string $path, mixed $action, ?string $name = null): void
    {
        $this->add('POST', $path, $action, $name);
    }

    public function put(string $path, mixed $action, ?string $name = null): void
    {
        $this->add('PUT', $path, $action, $name);
    }

    public function patch(string $path, mixed $action, ?string $name = null): void
    {
        $this->add('PATCH', $path, $action, $name);
    }

    public function delete(string $path, mixed $action, ?string $name = null): void
    {
        $this->add('DELETE', $path, $action, $name);
    }

    /**
     * گروه‌بندی مسیرها با پیشوند و میدل‌ویر مشترک.
     * مسیرهای داخل Closure به /api/api/... وصل نمی‌شوند بلکه پیشوند می‌گیرند.
     */
    public function group(string $prefix, Closure $callback, array $middleware = []): void
    {
        $this->groupStack[] = ['prefix' => $prefix, 'middleware' => $middleware];
        $callback($this);
        array_pop($this->groupStack);
    }

    private function applyGroupPrefix(string $path): string
    {
        $prefix = '';
        foreach ($this->groupStack as $group) {
            $prefix .= '/' . trim($group['prefix'], '/');
        }
        return $prefix . '/' . trim($path, '/');
    }

    private function currentGroupMiddleware(): array
    {
        $middleware = [];
        foreach ($this->groupStack as $group) {
            $middleware = [...$middleware, ...$group['middleware']];
        }
        return $middleware;
    }

    /**
     * پیدا کردن مسیر منطبق با درخواست.
     * خروجی: ['route' => ..., 'params' => ['id' => '5']] یا null
     */
    public function match(string $method, string $path): ?array
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== strtoupper($method)) {
                continue;
            }
            $pattern = $this->compile($route['path']);
            if (preg_match($pattern, $path, $matches)) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (!is_int($key)) {
                        $params[$key] = $value;
                    }
                }
                return ['route' => $route, 'params' => $params];
            }
        }
        return null;
    }

    /**
     * تبدیل الگوی مسیر به regex.
     * /posts/{id}     →  #^/posts/(?P<id>[^/]+)$#
     * /posts/{id:\d+} →  #^/posts/(?P<id>\d+)$#
     */
    private function compile(string $path): string
    {
        $pattern = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)(?::([^}]+))?\}/',
            static fn(array $m): string => '(?P<' . $m[1] . '>' . ($m[2] ?? '[^/]+') . ')',
            $path
        );

        return '#^' . $pattern . '$#u';
    }

    /**
     * تولید URL برای مسیر نام‌دار.
     * route('posts.show', ['id' => 7]) → /posts/7
     */
    public function route(string $name, array $params = []): string
    {
        if (!isset($this->named[$name])) {
            throw new RuntimeException("Route [{$name}] is not defined.");
        }

        $path = $this->named[$name]['path'];
        foreach ($params as $key => $value) {
            $path = preg_replace('/\{' . $key . '(:[^}]+)?\}/', (string) $value, $path, 1);
        }

        return $path;
    }

    /** همه‌ی مسیرها (برای دیباگ یا مستندسازی API) */
    public function getRoutes(): array
    {
        return $this->routes;
    }
}
