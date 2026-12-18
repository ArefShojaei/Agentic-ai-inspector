<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی Singleton (تک‌نمونه)
 * اجرا: php example/singleton.php
 */

final class AppConfig
{
    private static ?AppConfig $instance = null;

    /** @var array<string, string> */
    private array $settings = [];

    /** سازنده private: هیچ‌کس بیرون از کلاس new نمی‌زند */
    private function __construct()
    {
        // بارگذاری «پرهزینه» فقط یک بار برای همیشه رخ می‌دهد
        $this->settings = [
            'app_name' => 'فروشگاه زاگرس',
            'timezone' => 'Asia/Tehran',
        ];
        echo '[بارگذاری تنظیمات انجام شد]', PHP_EOL;
    }

    /** __clone و __wakeup هم قفل می‌شوند تا راه دور زدن بسته بماند */
    private function __clone()
    {
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function get(string $key, ?string $default = null): ?string
    {
        return $this->settings[$key] ?? $default;
    }
}

// ---- فراخوانی از سه نقطه‌ی مختلف برنامه ----
$a = AppConfig::getInstance();
$b = AppConfig::getInstance();

echo 'نام اپ: ', $a->get('app_name'), PHP_EOL;
echo $a === $b ? '✔ هر دو فراخوانی، همان یک نمونه‌اند (=== برقرار است)' : '✖ دو نمونه! یعنی الگو شکسته', PHP_EOL;
