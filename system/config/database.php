<?php

/**
 * کانفیگ دیتابیس (config/database.php)
 * ---------------------------------------
 * در این پروژه‌ی آموزشی پیش‌فرض SQLite است (بدون نصب چیزی کار می‌کند).
 * برای MySQL/PostgreSQL فقط این فایل را عوض کن؛
 * کد هیچ تغییری نمی‌خواهد چون همه‌چیز از Connection می‌گذرد.
 */

declare(strict_types=1);

return [
    'default' => 'sqlite',

    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            // ':memory:' برای دمو/تست — هر اجرا دیتابیس تازه
            'database' => ':memory:',
        ],

        'mysql' => [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'database' => 'php_library',
            'username' => 'root',
            'password' => '',
        ],

        'pgsql' => [
            'driver' => 'pgsql',
            'host' => '127.0.0.1',
            'database' => 'php_library',
        ],
    ],

    // برای دسترسی سریع: $config['database'] باید خودش connection باشد
    'driver' => 'sqlite',
    'database' => ':memory:',
];
