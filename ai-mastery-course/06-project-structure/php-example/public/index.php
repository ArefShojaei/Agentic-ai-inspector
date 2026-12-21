<?php

// Front controller: the only entry point of the application
// فرانت‌کنترلر: تنها نقطه ورود برنامه

declare(strict_types=1);

// Let the built-in dev server deliver real static files (css, js)
// سرور داخلی توسعه، فایل‌های استاتیک واقعی را مستقیم ارائه کند
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

// Base path of the project (one level above public/)
// مسیر پایه پروژه (یک سطح بالاتر از public)
define('BASE_PATH', dirname(__DIR__));

// PSR-4 autoloader: maps App\ classes to the src/ directory
// اتولودر PSR-4: کلاس‌های App\ را به پوشه src/ نگاشت می‌کند
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return; // Not our namespace, skip it / از فضای نام ما نیست، رد شو
    }
    $relative = substr($class, strlen($prefix)); // "Core\App"
    $file = BASE_PATH . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

// Escape helper used by all views (short alias of htmlspecialchars)
// تابع کمکی امن‌سازی خروجی در ویوها (نام کوتاه htmlspecialchars)
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Load application configuration
// بارگذاری تنظیمات برنامه
$config = require BASE_PATH . '/config/config.php';

// Boot the application kernel and handle the request
// راه‌اندازی کرنل برنامه و پردازش درخواست
$app = new App\Core\App($config);
$app->run();
