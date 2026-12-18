<?php

declare(strict_types=1);

/**
 * ثبت‌کننده‌ی لاگ — تک‌نمونه (Singleton).
 * شمارنده‌ی استاتیکِ $instances اثبات می‌کند در طول عمر برنامه فقط یک بار ساخته می‌شود.
 */
final class Logger
{
    public static int $instances = 0;

    private static ?Logger $instance = null;

    /** @var array<int, string> */
    private array $entries = [];

    private function __construct()
    {
        // کلید سازنده‌ی private: تنها مسیر ساخت، همان getInstance است
        ++self::$instances;
        $this->entries[] = '[bootstrap] لاگر ساخته شد';
    }

    private function __clone()
    {
        // قفل کپی: تک‌نمونه بودن نباید با clone دور زده شود
    }

    public function __wakeup()
    {
        throw new RuntimeException('unserialize تک‌نمونه ممنوع است');
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    public function info(string $message): void
    {
        $this->entries[] = '[info] ' . $message;
    }

    public function warning(string $message): void
    {
        $this->entries[] = '[warning] ' . $message;
    }

    public function error(string $message): void
    {
        $this->entries[] = '[error] ' . $message;
    }

    /** @return array<int, string> */
    public function entries(): array
    {
        return $this->entries;
    }

    public function printAll(): void
    {
        foreach ($this->entries as $entry) {
            echo '  ', $entry, PHP_EOL;
        }
    }
}
