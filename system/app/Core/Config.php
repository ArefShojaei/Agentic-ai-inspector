<?php

/**
 * مدیر تنظیمات (Configuration System)
 * --------------------------------------
 * تمام تنظیمات برنامه از پوشه‌ی config/ خوانده می‌شود و با کلید نقطه‌دار
 * قابل دسترسی است:
 *
 *   config('app.name')        → مقدار از config/app.php
 *   config('database.default') → مقدار از config/database.php
 *
 * مثال فایل config/app.php:
 *   return ['name' => 'Instagram', 'debug' => true];
 *
 * نکته آموزشی:
 *   الگوی «dot notation» با explode('.', $key) پیاده‌سازی می‌شود؛
 *   یعنی هر بخشی از کلید یک سطح از آرایه را باز می‌کند.
 */

declare(strict_types=1);

namespace App\Core;

final class Config
{
    /** تنظیمات به شکل آرایه‌ی تو در تو */
    private array $items = [];

    public function __construct(string $configPath)
    {
        foreach (glob($configPath . '/*.php') ?: [] as $file) {
            $name = basename($file, '.php');
            $loaded = require $file;
            if (is_array($loaded)) {
                $this->items[$name] = $loaded;
            }
        }
    }

    /**
     * خواندن یک مقدار با کلید نقطه‌دار.
     * config('cache.default') → items['cache']['default']
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $value = $this->items;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * نوشتن یک مقدار در حافظه (در طول همین درخواست اعمال می‌شود).
     * برای تغییر تنظیمات در زمان اجرا، نه تغییر فایل.
     */
    public function set(string $key, mixed $value): void
    {
        $segments = explode('.', $key);
        $target = &$this->items;

        foreach ($segments as $i => $segment) {
            if ($i === count($segments) - 1) {
                $target[$segment] = $value;
                break;
            }
            if (!isset($target[$segment]) || !is_array($target[$segment])) {
                $target[$segment] = [];
            }
            $target = &$target[$segment];
        }
    }

    /** آیا کلید وجود دارد؟ */
    public function has(string $key): bool
    {
        $current = $this->items;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return false;
            }
            $current = $current[$segment];
        }
        return true;
    }

    /** همه‌ی تنظیمات (برای دیباگ) */
    public function all(): array
    {
        return $this->items;
    }
}
