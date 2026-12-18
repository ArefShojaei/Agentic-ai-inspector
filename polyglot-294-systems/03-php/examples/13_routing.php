<?php
// مثال ۱۳: Routing System (#1) — دقیقاً سبک فایل زمینه:
//   $app->get('/users', [UserController::class, 'index']);
// اجرا: php examples/13_routing.php

final class Router
{
    /** @var array<int, array{method:string, regex:string, params:array, handler:callable}> */
    private array $routes = [];

    private function compile(string $pattern): array
    {
        $params = [];
        $parts = [];
        foreach (explode('/', $pattern) as $part) {
            if (str_starts_with($part, '{')) {              // پارامتر مسیر: /users/{id}
                $params[] = trim($part, '{}');
                $parts[] = '([^/]+)';
            } else {
                $parts[] = preg_quote($part, '#');
            }
        }
        return ['regex' => '#^' . implode('/', $parts) . '/?$#', 'params' => $params];
    }

    private function add(string $method, string $pattern, callable|array $handler): static
    {
        // [UserController::class, 'index'] → callable:
        if (is_array($handler)) $handler = [new $handler[0], $handler[1]];
        $c = $this->compile($pattern);
        $this->routes[] = [
            'method' => $method, 'regex' => $c['regex'],
            'params' => $c['params'], 'handler' => $handler,
        ];
        return $this;                                       // chainable
    }

    public function get(string $p, callable|array $h): static    { return $this->add('GET', $p, $h); }
    public function post(string $p, callable|array $h): static   { return $this->add('POST', $p, $h); }
    public function put(string $p, callable|array $h): static    { return $this->add('PUT', $p, $h); }
    public function delete(string $p, callable|array $h): static { return $this->add('DELETE', $p, $h); }

    public function dispatch(string $method, string $uri): mixed
    {
        $path = parse_url($uri, PHP_URL_PATH);
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;
            if (!preg_match($route['regex'], $path, $m)) continue;
            $params = [];
            foreach ($route['params'] as $i => $name) {
                $params[$name] = $m[$i + 1];
            }
            return ($route['handler'])($params);             // اجرا با params
        }
        return "❌ 404: $method $path";
    }
}

// ---------------- مثل فایل زمینه ----------------
class UserController
{
    public function index(array $params): string { return "[GET] لیست کاربران"; }
    public function store(array $params): string  { return "[POST] ساخت کاربر"; }
    public function show(array $params): string   { return "[GET] کاربر {$params['id']}"; }
    public function destroy(array $params): string { return "[DELETE] حذف {$params['id']}"; }
}

$app = new Router();

// 👇 دقیقاً سبک فایل زمینه:
$app->get('/users', [UserController::class, 'index']);
$app->post('/users', [UserController::class, 'store']);
$app->get('/users/{id}', [UserController::class, 'show']);
$app->delete('/users/{id}', [UserController::class, 'destroy']);
// با closure هم می‌شود:
$app->get('/ping/{name}', fn (array $p) => "pong {$p['name']}");

echo $app->dispatch('GET', '/users'), "\n";
echo $app->dispatch('POST', '/users'), "\n";
echo $app->dispatch('GET', '/users/42'), "\n";
echo $app->dispatch('DELETE', '/users/42'), "\n";
echo $app->dispatch('GET', '/ping/mini'), "\n";
echo $app->dispatch('GET', '/not-found'), "\n";
