<?php

declare(strict_types=1);

/**
 * قرارداد فرمان (Command).
 * هر ویرایش، یک شیء است که می‌داند چطور خودش را اجرا و واگرد کند.
 */
interface Command
{
    /** اجرای عملیات روی گیرنده */
    public function execute(): void;

    /** واگرد کردن همان عملیات (برعکسِ execute) */
    public function undo(): void;

    /** توضیح فارسی برای نمایش در تاریخچه */
    public function describe(): string;
}
