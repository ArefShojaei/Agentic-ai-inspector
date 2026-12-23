<?php

declare(strict_types=1);

namespace Cores\Patterns\Creational;

/**
 * الگوی Singleton — فقط یک نمونه در کل چرخهٔ برنامه.
 *
 * در لاراول Singleton معمولاً به‌صورت «binding در Container» دیده
 * می‌شود ($app->singleton)؛ این نسخهٔ کلاسیکِ آموزشی است.
 */
final class Logger
{
    private static ?Logger $instance = null;

    /** @var array<int,string> */
    private array $logs = [];

    private function __construct()
    {
        // سازندهٔ خصوصی: new از بیرون ممنوع
    }

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    public function log(string $level, string $message): void
    {
        $this->logs[] = sprintf('[%s] %s', strtoupper($level), $message);
    }

    /** @return array<int,string> */
    public function logs(): array
    {
        return $this->logs;
    }
}
