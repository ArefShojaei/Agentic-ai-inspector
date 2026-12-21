<?php

// Router: maps "METHOD + path" to a controller action, with optional middleware.
// روتر: نگاشت «متد + مسیر» به اکشن کنترلر، همراه با میان‌افزار اختیاری.

declare(strict_types=1);

namespace Api\Core;

final class Router
{
    /** @var array<int, array{method: string, pattern: string, handler: array{0: class-string, 1: string}, middleware: array<class-string>}> */
    private array $routes = [];

    public function get(string $pattern, array $handler, array $middleware = []): void
    {
        $this->add('GET', $pattern, $handler, $middleware);
    }

    public function post(string $pattern, array $handler, array $middleware = []): void
    {
        $this->add('POST', $pattern, $handler, $middleware);
    }

    public function put(string $pattern, array $handler, array $middleware = []): void
    {
        $this->add('PUT', $pattern, $handler, $middleware);
    }

    public function delete(string $pattern, array $handler, array $middleware = []): void
    {
        $this->add('DELETE', $pattern, $handler, $middleware);
    }

    private function add(string $method, string $pattern, array $handler, array $middleware): void
    {
        $this->routes[] = [
            'method' => $method,
            'pattern' => $pattern,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    // Match the incoming request, run middleware, then call the controller action.
    // تطبیق درخواست ورودی، اجرای میان‌افزارها و سپس فراخوانی اکشن کنترلر.
    public function dispatch(Request $request): void
    {
        $allowedMethods = [];

        foreach ($this->routes as $route) {
            $regex = self::compile($route['pattern']);

            if (preg_match($regex, $request->path(), $matches) !== 1) {
                continue; // path does not match this route / مسیر با این روت نمی‌خواند
            }

            if ($route['method'] !== $request->method()) {
                $allowedMethods[] = $route['method']; // path exists with another method / مسیر با متد دیگری موجود است
                continue;
            }

            // Path params like {id} are attached to the request
            // پارامترهای مسیر مثل {id} به درخواست الصاق می‌شوند
            $request->setParams(array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY));

            // Middleware chain: any non-null response short-circuits (e.g. 401)
            // زنجیره میان‌افزار: پاسخ غیر null کل زنجیره را قطع می‌کند (مثلاً 401)
            foreach ($route['middleware'] as $middleware) {
                $response = $middleware::handle($request);
                if ($response !== null) {
                    $response->send();
                    return;
                }
            }

            [$controllerClass, $action] = $route['handler'];
            $response = (new $controllerClass())->$action($request);
            $response->send();
            return;
        }

        // Path matched but method did not -> 405, otherwise 404
        // مسیر پیدا شد اما متد نه -> 405، در غیر این صورت 404
        if ($allowedMethods !== []) {
            Response::json(['error' => ['code' => 'METHOD_NOT_ALLOWED', 'message' => 'Method not allowed.']], 405)
                ->header('Allow', implode(', ', array_values(array_unique($allowedMethods))))
                ->send();
            return;
        }

        Response::notFound('No route matches ' . $request->method() . ' ' . $request->path() . '.')->send();
    }

    // Turn "/api/tasks/{id}" into regex "#^/api/tasks/(?P<id>[^/]+)$#"
    // تبدیل «/api/tasks/{id}» به عبارت باقاعده «#^/api/tasks/(?P<id>[^/]+)$#»
    private static function compile(string $pattern): string
    {
        return '#^' . preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
    }
}
