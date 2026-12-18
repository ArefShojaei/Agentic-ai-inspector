<?php

declare(strict_types=1);

/** روتر ساده: مسیرها را نگه می‌دارد و درخواست را به مسیر متناظر نگاشت می‌کند */
final class Router
{
    /** @var array<string, array{class-string, string}> مسیرها به‌شکل method+path */
    private array $routes = [];

    public function add(string $method, string $path, string $controller, string $action): void
    {
        $this->routes["{$method} {$path}"] = ['controller' => $controller, 'action' => $action];
    }

    /** @return array{controller: class-string, action: string, params: array<string,string>}|null */
    public function match(string $method, string $path): ?array
    {
        foreach ($this->routes as $routePath => $route) {
            [$routeMethod, $pattern] = explode(' ', $routePath);
            if ($routeMethod !== $method) {
                continue;
            }
            // تبدیل /users/{id} به regex
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>\d+)', $pattern) . '$#';
            if (preg_match($regex, $path, $matches) === 1) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                return ['controller' => $route['controller'], 'action' => $route['action'], 'params' => $params];
            }
        }
        return null;
    }
}
