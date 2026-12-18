<?php

declare(strict_types=1);

/**
 * مسئولیتِ تنها: ثبت رخدادها (لاگ).
 */
final class Logger
{
    public function info(string $message): void
    {
        echo '  [Log] ' . $message . PHP_EOL;
    }

    public function error(string $message): void
    {
        echo '  [Log/خطا] ' . $message . PHP_EOL;
    }
}
