<?php

declare(strict_types=1);

namespace Mini\Routing;

/**
 * Routing System (#1) — GET/POST/PUT/PATCH/DELETE با پارامترهای {id}
 * سبک فایل زمینه: $app->get('/users', [UserController::class, 'index']);
 */
final class Router
{
    /** @var array<int, array{method: string, regex: string, params: string[], handler: callable|array}> */
    private array $routes = [];

    private function compile(string $pattern): array
    {
        $params = [];
        $parts = [];
        foreach (explode('/', $pattern) as $part) {
            if ($part !== '' && str_starts_with($part, '{')) {
                $params[] = trim($part, '{}');
                $parts[] = '([^/]+)';
            } else {
                $parts[] = preg_quote($part, '#');
            }
        }
        return ['#^' . implode('/', $parts) . '/?$#', $params];
    }

    private function add(string $method, string $pattern, callable|array $handler): static
    {
        [$regex, $params] = $this->compile($pattern);
        $this->routes[] = [
            'method' => $method, 'regex' => $regex,
            'params' => $params, 'handler' => $handler,
        ];
        return $this;
    }

    public function get(string $p, callable|array $h): static    { return $this->add('GET', $p, $h); }
    public function post(string $p, callable|array $h): static   { return $this->add('POST', $p, $h); }
    public function put(string $p, callable|array $h): static    { return $this->add('PUT', $p, $h); }
    public function patch(string $p, callable|array $h): static  { return $this->add('PATCH', $p, $h); }
    public function delete(string $p, callable|array $h): static { return $this->add('DELETE', $p, $h); }

    /** @return array{handler: callable, params: array<string, string>}|null */
    public function match(string $method, string $path): ?array
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;
            if (!preg_match($route['regex'], $path, $m)) continue;
            $params = [];
            foreach ($route['params'] as $i => $name) {
                $params[$name] = $m[$i + 1];
            }
            return ['handler' => $route['handler'], 'params' => $params];
        }
        return null;
    }

    /** @return array<int, array{method: string, pattern: string}> */
    public function list(): array
    {
        $out = [];
        foreach ($this->routes as $r) {
            $out[] = ['method' => $r['method'], 'params' => $r['params']];
        }
        return $out;
    }
}
