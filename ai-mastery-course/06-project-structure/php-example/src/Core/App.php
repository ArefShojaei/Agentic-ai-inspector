<?php

// Minimal application kernel: routing, dispatching and view rendering
// کرنل مینیمال برنامه: روتینگ، دیسپچ و رندر ویو

declare(strict_types=1);

namespace App\Core;

class App
{
    /** @param array<string, mixed> $config application settings / تنظیمات برنامه */
    public function __construct(private array $config)
    {
        // Share the database settings with the Database class
        // تنظیمات دیتابیس را در اختیار کلاس Database قرار می‌دهیم
        Database::init($config['database']);
    }

    // Handle the current HTTP request from start to response
    // پردازش درخواست HTTP فعلی از ابتدا تا پاسخ
    public function run(): void
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';

        // Normalize: drop trailing slash (except the root "/")
        // نرمال‌سازی: حذف اسلش انتهایی (به جز ریشه «/»)
        $uri = rtrim($uri, '/') ?: '/';

        $route = $this->match($uri);
        echo $route !== null ? $this->dispatch($route) : $this->notFound();
    }

    /** @return array<string, mixed>|null matched route definition / تعریف مسیر تطبیق‌شده */
    private function match(string $uri): ?array
    {
        $routes = require BASE_PATH . '/config/routes.php';

        foreach ($routes as $pattern => $definition) {
            // Turn "/products/{id}" into "#^/products/(\d+)$#"
            // «/products/{id}» را به عبارت باقاعده بالا تبدیل می‌کنیم
            $regex = '#^' . preg_replace('#\{[a-z]+\}#', '(\d+)', $pattern) . '$#';

            if (preg_match($regex, $uri, $matches) === 1) {
                array_shift($matches); // Drop the full match / حذف تطابق کامل

                // Route params are digits, so cast them to int
                // پارامترهای مسیر عددند، پس به int تبدیل می‌شوند
                $definition['params'] = array_map(
                    static fn (string $m): int => (int) $m,
                    $matches
                );
                return $definition;
            }
        }

        return null; // No route matched / هیچ مسیری تطبیق نشد
    }

    /** @param array<string, mixed> $route route definition / تعریف مسیر */
    private function dispatch(array $route): string
    {
        $class = 'App\\Controllers\\' . $route['controller'];
        $method = $route['method'];

        // Unknown controller or method means 404, not a crash
        // کنترلر یا متد ناشناخته یعنی 404، نه کرش برنامه
        if (!class_exists($class) || !method_exists($class, $method)) {
            return $this->notFound();
        }

        $controller = new $class();
        return $controller->{$method}(...($route['params'] ?? []));
    }

    // Render a view template inside the base layout and return its HTML
    // رندر قالب ویو داخل لایه پایه و برگرداندن HTML آن
    public static function render(string $template, array $data = []): string
    {
        extract($data, EXTR_SKIP);

        // First render the page itself, then wrap it in the layout
        // اول خود صفحه را رندر می‌کنیم، بعد داخل لایه پیچیده می‌شود
        ob_start();
        require BASE_PATH . '/views/' . $template;
        $content = (string) ob_get_clean();

        ob_start();
        require BASE_PATH . '/views/layouts/base.php';
        return (string) ob_get_clean();
    }

    // Build a minimal 404 page (inline on purpose: no extra view file)
    // ساخت یک صفحه 404 مینیمال (عمداً داخل همین کلاس: بدون فایل ویوی اضافه)
    private function notFound(): string
    {
        http_response_code(404);
        return '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8">'
            . '<title>404</title></head><body>'
            . '<h1>404 — صفحه پیدا نشد</h1>'
            . '<p><a href="/">بازگشت به صفحه اصلی</a></p></body></html>';
    }
}
