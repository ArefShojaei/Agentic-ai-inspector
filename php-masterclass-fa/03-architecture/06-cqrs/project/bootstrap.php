<?php

declare(strict_types=1);

/**
 * بارگذار ساده: namespace «Cqrs\» را به پوشه‌های پروژه نگاشت می‌کند.
 * Cqrs\ReadSide\OrderListView → ReadSide/OrderListView.php
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'Cqrs\\';
    if (str_starts_with($class, $prefix) === false) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
