<?php

declare(strict_types=1);

/** لاگر ساده — وابستگی مشترک سرویس‌ها */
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
