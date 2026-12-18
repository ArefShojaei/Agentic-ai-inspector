<?php

declare(strict_types=1);

/**
 * نقطه‌ی ورود واحد — همه‌ی درخواست‌ها از این‌جا عبور می‌کنند:
 * نگاشت مسیر، ساخت کنترلر، فراخوانی اکشن، و پاسخ.
 */
final class FrontController
{
    public function __construct(
        private readonly Router $router,
    ) {
    }

    public function handle(Request $request): Response
    {
        $route = $this->router->match($request->method, $request->path);

        if ($route === null) {
            return new Response("مسیر «{$request->path}» پیدا نشد.", 404);
        }

        // ساخت کنترلر با نمونه‌ی واقعی (در فریم‌ورک واقعی: از کانتینر)
        $controller = new $route['controller']();
        $action = $route['action'];

        return $controller->$action(...array_values($route['params']));
    }
}
