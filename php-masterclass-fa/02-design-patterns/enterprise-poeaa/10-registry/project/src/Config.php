<?php

declare(strict_types=1);

/** تنظیمات برنامه — شیء پرمصرفِ فقط-خواندنی که یک‌بار در bootstrap ساخته می‌شود */
final class Config
{
    /** @param array<string, string> $settings */
    public function __construct(
        private readonly array $settings,
    ) {
    }

    /** خواندن یک تنظیم با مقدار پیش‌فرض */
    public function get(string $key, ?string $default = null): ?string
    {
        return $this->settings[$key] ?? $default;
    }
}
