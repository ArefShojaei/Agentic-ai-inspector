<?php

/**
 * توابع کمکی سراسری (Helper Functions)
 * --------------------------------------
 * این توابع مثل کمک‌های سراسری لاراول (dd, config, env و ...) کار می‌کنند؛
 * اما تعدادشان عمداً کم و مسئولیتشان روشن است.
 *
 * نکته آموزشی:
 *   کد تمیز یعنی «چیزهای تکراری را یک‌جا جمع کن».
 *   مثلاً env() را ۵۰ بار در پروژه می‌نویسیم؛ پس یک تابع کمکی برایش تعریف می‌کنیم.
 */

declare(strict_types=1);

use App\Core\Application;

if (!function_exists('app')) {
    /**
     * دسترسی به نمونه‌ی برنامه یا یک سرویس داخل کانتینر.
     * app() → خود Application، app('db') → سرویس دیتابیس.
     */
    function app(string $id = ''): mixed
    {
        $instance = Application::getInstance();
        return $id === '' ? $instance : $instance->get($id);
    }
}

if (!function_exists('config')) {
    /** خواندن یک مقدار تنظیم با نقطه: config('app.name') */
    function config(string $key, mixed $default = null): mixed
    {
        return Application::getInstance()->get('config')->get($key, $default);
    }
}
