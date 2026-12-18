<?php

declare(strict_types=1);

/**
 * بارگذار ساده: namespace «Modular\» را به پوشه‌های پروژه نگاشت می‌کند.
 * Modular\Modules\Catalog\Api\CatalogApi → modules/Catalog/Api/CatalogApi.php
 * (پوشه‌ی modules با حرف کوچک؛ برای یکدستی namespace با Modules نگاشت می‌شود)
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'Modular\\';
    if (str_starts_with($class, $prefix) === false) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    // پوشه‌ی modules با حرف کوچک؛ namespace با Modules نگاشت می‌شود
    $relative = (string) preg_replace('#^Modules\\\\#', 'modules\\', $relative);
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
