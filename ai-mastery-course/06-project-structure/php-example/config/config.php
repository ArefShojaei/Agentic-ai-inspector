<?php

// Application configuration with safe defaults
// تنظیمات برنامه همراه با مقدارهای پیش‌فرض امن

// Fallback base path for direct usage of this file
// مسیر پایه جایگزین برای استفاده مستقیم از همین فایل
defined('BASE_PATH') || define('BASE_PATH', dirname(__DIR__));

return [
    // Environment name (set APP_ENV on real servers)
    // نام محیط (در سرور واقعی APP_ENV را تنظیم کنید)
    'app' => [
        'name' => 'فروشگاه نمونه',
        'env' => getenv('APP_ENV') ?: 'development',
    ],

    // SQLite database file path (set DB_PATH to override)
    // مسیر فایل دیتابیس SQLite (برای تغییر DB_PATH را تنظیم کنید)
    'database' => [
        'path' => getenv('DB_PATH') ?: BASE_PATH . '/storage/db.sqlite',
    ],
];
