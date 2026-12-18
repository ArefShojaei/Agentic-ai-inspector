<?php

declare(strict_types=1);

/**
 * پیکربندی برنامه — تک‌نمونه (Singleton).
 * «خواندن فایل تنظیمات» پرهزینه است؛ با تک‌نمونه فقط یک بار در طول درخواست انجام می‌شود.
 */
final class Config
{
    public static int $instances = 0;

    private static ?Config $instance = null;

    /** @var array<string, string|int|bool> */
    private array $settings = [];

    private function __construct()
    {
        ++self::$instances;

        // شبیه‌سازیِ خواندن فایل/محیط؛ در برنامه واقعی parse_ini_file یا getenv صدا می‌شود
        $this->settings = [
            'app_name'      => 'فروشگاه زاگرس',
            'debug'         => true,
            'max_basket'    => 50,
            'currency'      => 'ریال',
        ];
    }

    private function __clone()
    {
        // قفل کپی
    }

    public function __wakeup()
    {
        throw new RuntimeException('unserialize تک‌نمونه ممنوع است');
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    public function get(string $key, string|int|bool|null $default = null): string|int|bool|null
    {
        return $this->settings[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->settings);
    }
}
