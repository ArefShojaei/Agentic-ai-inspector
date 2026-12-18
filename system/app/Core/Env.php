<?php

/**
 * مدیریت محیط اجرا (Environment / .env)
 * ---------------------------------------
 * فایل .env حاوی اطلاعات محیطی است که نباید در گیت قرار گیرد:
 * کلیدهای API، رمز دیتابیس، حالت دیباگ و ...
 *
 * نمونه‌ی محتوا (فایل .env.example داخل پروژه):
 *   APP_NAME="PHP System Library"
 *   APP_ENV=local
 *   APP_DEBUG=true
 *   DB_CONNECTION=sqlite
 *   DB_DATABASE=database/app.sqlite
 *
 * نکته‌ی امنیتی:
 *   هرگز فایل .env واقعی را commit نکنید؛ فقط .env.example را.
 */

declare(strict_types=1);

namespace App\Core;

final class Env
{
    /** مقادیر پارش‌شده‌ی فایل .env */
    private array $items = [];

    public function __construct(string $filePath)
    {
        $this->load($filePath);
    }

    /**
     * خواندن فایل .env و پارس ساده‌ی آن
     * هر خط: KEY=VALUE (فاصله‌ها دور = آزاد است، مقادیر با "" نقل قول می‌شوند)
     */
    private function load(string $filePath): void
    {
        if (!is_file($filePath)) {
            return; // بدون .env هم برنامه کار می‌کند؛ مقادیر پیش‌فرض استفاده می‌شوند
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);

            // خطوط کامنت با # شروع می‌شوند
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $parts = explode('=', $line, 2);
            if (count($parts) !== 2) {
                continue;
            }

            [$key, $value] = $parts;
            $key = trim($key);
            $value = trim($value);

            // حذف نقل‌قول دور مقدار
            if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && str_ends_with($value, $value[0])) {
                $value = substr($value, 1, -1);
            }

            $this->items[$key] = $this->cast($value);
        }
    }

    /**
     * تبدیل مقدار متنی به نوع واقعی PHP
     * "true" → true ، "null" → null ، "123" → 123
     */
    private function cast(string $value): mixed
    {
        return match (strtolower($value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty' => '',
            default => is_numeric($value) ? str_contains($value, '.') ? (float) $value : (int) $value : $value,
        };
    }

    /**
     * گرفتن یک متغیر محیطی؛ اول از .env، بعد از getenv و در آخر مقدار پیش‌فرض.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->items)) {
            return $this->items[$key];
        }

        $fromServer = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if ($fromServer !== false && $fromServer !== null) {
            return $this->cast((string) $fromServer);
        }

        return $default;
    }
}
