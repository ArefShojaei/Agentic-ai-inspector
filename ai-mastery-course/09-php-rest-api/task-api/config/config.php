<?php

// Central configuration: constants loaded from environment variables with safe defaults.
// پیکربندی مرکزی: ثابت‌ها از متغیرهای محیطی با مقادیر پیش‌فرض امن بارگذاری می‌شوند.

declare(strict_types=1);

// SECURITY WARNING: the default JWT_SECRET is for development ONLY.
// هشدار امنیتی: مقدار پیش‌فرض JWT_SECRET فقط برای توسعه است.
// In production ALWAYS set a strong env value (>= 32 random chars), e.g.:
// در محیط عملیاتی همیشه یک مقدار قوی از env بدهید (حداقل ۳۲ کاراکتر تصادفی)، مثلاً:
//   export JWT_SECRET=$(openssl rand -hex 32)

// Tiny .env loader (dev convenience): fill env vars from .env file if not already set.
// بارگذار سبک .env (برای راحتی توسعه): اگر متغیر از قبل ست نشده، از فایل .env می‌خواند.
$envFile = __DIR__ . '/../.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        // Skip comments and lines without "="
        // کامنت‌ها و خطوط بدون «=» رد می‌شوند
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        putenv(trim($key) . '=' . trim($value));
    }
}

// JWT signing secret (HS256 key) — override in production!
// کلید امضای JWT (کلید HS256) — در محیط عملیاتی بازنویسی کنید!
define('JWT_SECRET', getenv('JWT_SECRET') ?: 'dev-only-secret-change-me-in-production-32chars');

// Token lifetime in seconds (1 hour by default)
// طول عمر توکن به ثانیه (پیش‌فرض: یک ساعت)
define('JWT_TTL', (int) (getenv('JWT_TTL') ?: 3600));

// Absolute path of the SQLite database file
// مسیر مطلق فایل دیتابیس SQLite
define('DB_PATH', getenv('DB_PATH') ?: __DIR__ . '/../data/tasks.sqlite');

// Application environment: development | production
// محیط اجرای برنامه: development | production
define('APP_ENV', getenv('APP_ENV') ?: 'development');
