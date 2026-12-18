<?php

declare(strict_types=1);

/**
 * اینترفیس مشترک همه‌ی انبارها — کد مشتری فقط با این کار می‌کند، نه با کلاس‌های مشخص
 */
interface StorageConnection
{
    public function save(string $key, string $value): string;

    public function load(string $key): string;

    /** توضیح کوتاه برای گزارش نهایی */
    public function describe(): string;
}
