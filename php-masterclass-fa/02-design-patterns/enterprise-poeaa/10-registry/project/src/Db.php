<?php

declare(strict_types=1);

/**
 * اتصال (شبیه‌سازی‌شده‌ی) دیتابیس — نمونه‌ی یک شیء «سنگین و پرمصرف».
 * Logger لازم دارد ولی از سازنده نمی‌گیرد؛ خودش از Registry برمی‌دارد.
 */
final class Db
{
    private readonly Logger $logger;

    public function __construct(
        private readonly string $dsn,
    ) {
        // وابستگی پرمصرف از Registry — الگوی موضوع همین بحث است
        $this->logger = Registry::get('log', 'default');
    }

    /** اجرای یک کوئری و لاگ آن */
    public function query(string $sql): string
    {
        $this->logger->info("اجرای {$sql} روی {$this->dsn}");

        return "نتیجه‌ی «{$sql}»";
    }
}
