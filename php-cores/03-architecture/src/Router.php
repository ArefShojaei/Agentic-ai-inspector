<?php

declare(strict_types=1);

namespace Cores\Architecture;

use RuntimeException;

/**
 * Router — تطبیق مسیر با پشتیبانی از پارامتر {name}.
 * نگاشت: ['GET', '/orders/{id}', [OrderController::class, 'show']]
 */
final class Router
{
    /** @var array<int, array{method: string, pattern: string, handler: Closure|array}> */
    private array $routes = [];

    public function get(string $path, Closure|array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, Closure|array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    private function add(string $method, string $path, Closure|array $handler): void
    {
        // تبدیل '/orders/{id}' به regex: #^/orders/(?P<id>[^/]+)$#
        $pattern = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $path) . '$#u';

        $this->routes[] = compact('method', 'pattern', 'handler') + ['path' => $path];
    }

    /**
     * @return array{handler: Closure|array, params: array<string,string>}
     */
    public function match(string $method, string $path): array
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['pattern'], $path, $matches) === 1) {
                // فقط گروه‌های نام‌دار (params) را نگه دار
                $params = array_filter(
                    $matches,
                    fn ($k) => !is_int($k),
                    ARRAY_FILTER_USE_KEY,
                );

                return ['handler' => $route['handler'], 'params' => $params];
            }
        }

        throw new RuntimeException("Route پیدا نشد: {$method} {$path}", 404);
    }
}
