<?php

declare(strict_types=1);

/**
 * هسته ۸ — Template Engine: اجرای دمو
 * اجرا:  php demo.php
 */

require __DIR__ . '/src/Compiler.php';
require __DIR__ . '/src/Engine.php';

use Cores\Template\Compiler;
use Cores\Template\Engine;

$compiler = new Compiler(
    viewsPath: __DIR__ . '/views',
    cachePath: __DIR__ . '/cache',
);

$engine = new Engine($compiler);

echo '== 1) رندر view اصلی با داده‌های واقعی ==' . PHP_EOL . PHP_EOL;

$html = $engine->render('home', [
    'title' => 'کاربران سیستم',
    'brand' => 'PatternsBox',
    'users' => [
        ['name' => 'سارا محمدی', 'role' => 'admin'],
        ['name' => 'Ali Karimi', 'role' => 'customer'],
    ],
    // حملهٔ XSS نمونه — موتور باید فرارش بدهد:
    'xss' => '<script>alert("pwned")</script>',
]);

echo $html . PHP_EOL;

echo '== 2) تست امنیت: آیا خروجی {{ }} فرار می‌دهد؟ ==' . PHP_EOL . PHP_EOL;

var_dump(
    str_contains($html, '<script>alert'),        // باید false باشد
    str_contains($html, '&lt;script&gt;'),        // باید true باشد (فرار شده)
);

echo PHP_EOL . '== 3) کش کامپایل: فایل PHP تولیدشده ==' . PHP_EOL . PHP_EOL;

$cachedFile = __DIR__ . '/cache/home.php';

if (is_file($cachedFile)) {
    // چند خط اولِ کد کامپایل‌شده — قلب موتور
    $lines = array_slice(explode("\n", (string) file_get_contents($cachedFile)), 0, 16);
    echo implode("\n", $lines) . "\n  ...\n";
}

echo PHP_EOL . '== 4) رندر دوباره = خواندن از کش (بدون کامپایل مجدد) ==' . PHP_EOL;

$start = microtime(true);
$engine->render('home', ['title' => 't', 'brand' => 'b', 'users' => [], 'xss' => '']);
printf('  رندر دوم: %.3f ms (از کش)%s', (microtime(true) - $start) * 1000, PHP_EOL);
