<?php

declare(strict_types=1);

/**
 * روتر مینیمال — قلب Front Controller.
 * الگوی مسیر مثل '/book/{id}' را به regex تبدیل می‌کند و پارامترها را
 * به‌صورت آرگومان به اکشنِ کنترلر پاس می‌دهد.
 */
final class Router
{
    /** @var array<string, list<array{pattern: string, handler: callable}>> */
    private array $routes = [];

    public function get(string $pattern, callable $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    private function add(string $method, string $pattern, callable $handler): void
    {
        $this->routes[$method][] = ['pattern' => $pattern, 'handler' => $handler];
    }

    /**
     * درخواست را به اکشن مناسب می‌فرستد و خروجی رندرشده را برمی‌گرداند.
     * اگر مسیری نبود، callable پیش‌فرض 404 اجرا می‌شود.
     */
    public function dispatch(string $method, string $uri, ?callable $notFound = null): string
    {
        // نرمال‌سازی: «/» و «/books/» هر دو به «/books» تبدیل می‌شوند
        $path = $uri === '/' ? '' : rtrim($uri, '/');

        foreach ($this->routes[$method] ?? [] as $route) {
            $pattern = $route['pattern'] === '/' ? '' : rtrim($route['pattern'], '/');
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>\d+)', $pattern) . '$#';

            if (preg_match($regex, $path, $matches) === 1) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                // پارامترهای عددی مسیر (مثل {id}) را به int تبدیل کن
                $params = array_map(
                    static fn (string $v): string|int => ctype_digit($v) ? (int) $v : $v,
                    array_values($params),
                );

                return ($route['handler'])(...$params);
            }
        }

        return $notFound !== null ? $notFound() : 'HTTP/1.1 404 Not Found';
    }
}
