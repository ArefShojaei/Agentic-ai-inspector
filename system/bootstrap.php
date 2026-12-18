<?php

/**
 * شروع‌گر پروژه (Bootstrap)
 * ---------------------------
 * نقش این فایل مثل vendor/autoload.php در لاراول است:
 * همه‌چیز از همین‌جا شروع می‌شود.
 *
 * وظایفش:
 *   ۱) خطاهای PHP را به Exception تبدیل می‌کند (تا مدیر خطا با آن‌ها مثل استثنا رفتار کند)
 *   ۲) کلاس‌ها را به صورت خودکار بارگذاری می‌کند (PSR-4 بدون Composer)
 *   ۳) محیط اجرا (Environment) را از فایل .env می‌خواند
 *
 * نکته آموزشی:
 *   Autoloading یعنی «بارگذاری خودکار»: به‌جای require کردن دستی هر کلاس،
 *   با توابع spl_autoload_register به PHP یاد می‌دهیم کلاس‌ها را کجا پیدا کند.
 *   قاعده PSR-4 می‌گوید namespace دقیقاً با مسیر پوشه‌ها منطبق باشد:
 *   App\Core\Router  →  app/Core/Router.php
 */

declare(strict_types=1);

define('BASE_PATH', __DIR__);

/**
 * تبدیل خطاهای PHP به ErrorException
 * تا همه‌ی خطاها از مسیر یکسان (Exception Handler) عبور کنند.
 */
set_error_handler(static function (int $severity, string $message, string $file = '', int $line = 0): bool {
    if (!(error_reporting() & $severity)) {
        return false; // خطایی که با @ خاموش شده، نادیده گرفته می‌شود
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

/**
 * بارگذار خودکار کلاس‌ها (PSR-4)
 * App\Core\Router → app/Core/Router.php
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix)); // "Core\Router"
    $path = BASE_PATH . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

require BASE_PATH . '/app/Support/helpers.php';
