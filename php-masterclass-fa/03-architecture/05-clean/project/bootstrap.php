<?php

declare(strict_types=1);

/**
 * بارگذار ساده — نگاشت namespace به پوشه:
 *   Shop\Entities\Book   →  Entities/Book.php
 *   Shop\UseCases\Port\In\PlaceOrderInputPort → UseCases/Port/In/PlaceOrderInputPort.php
 * این چند خط، نقش Autoloader فریم‌ورک‌ها را بازی می‌کند.
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'Shop\\';
    if (str_starts_with($class, $prefix) === false) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
