<?php

declare(strict_types=1);

/**
 * دموی مینیمال Front Controller — همه‌چیز در یک فایل.
 * یک نقطه‌ی ورود + نگاشت مسیر به تابع.
 */

$routes = [
    '/'       => static fn (): string => 'صفحه‌ی اصلی',
    '/about'  => static fn (): string => 'درباره‌ی ما',
];

/** نقطه‌ی ورود واحد: هر «درخواست» از همین تابع می‌گذرد */
function handle(array $routes, string $path): string
{
    if (!isset($routes[$path])) {
        return "404 — مسیر {$path} پیدا نشد";
    }

    return $routes[$path]();
}

// شبیه‌سازی چند درخواست
foreach (['/', '/about', '/contact'] as $path) {
    echo "GET {$path} → " . handle($routes, $path) . "\n";
}
