<?php

declare(strict_types=1);

// ✅ استثنای دامنه‌ای: «کارمند پیدا نشد» یک رویداد شناخته‌شده‌ی این حوزه است،
// نه die('err') و نه return null که فراخواننده یادش برود چک کند.
final class EmployeeNotFoundException extends RuntimeException
{
    public static function withName(string $name): self
    {
        return new self("کارمندی با نام «{$name}» در فهرست پرسنل یافت نشد.");
    }
}
