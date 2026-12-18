<?php

declare(strict_types=1);

/** دیتابیس MySQL — پیاده‌سازیِ مشخص (لازم نیست اینترفیس باشد؛ در این نسخه فقط یک کلاس است) */
final class MySQLDatabase
{
    public function query(string $sql): string
    {
        return "[MySQL] اجرای: {$sql}";
    }
}
