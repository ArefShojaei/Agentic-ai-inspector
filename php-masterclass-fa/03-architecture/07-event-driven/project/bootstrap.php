<?php

declare(strict_types=1);

/**
 * بارگذار ساده: namespace «EventDriven\» را به پوشه‌های پروژه نگاشت می‌کند.
 * EventDriven\Subscribers\EmailSubscriber → Subscribers/EmailSubscriber.php
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'EventDriven\\';
    if (str_starts_with($class, $prefix) === false) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
