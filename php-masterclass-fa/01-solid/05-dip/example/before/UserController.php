<?php

declare(strict_types=1);

require_once __DIR__ . '/MySQLDatabase.php';

/**
 * کنترلرِ «چسبیده به پیاده‌سازی»: خودش شیء MySQL می‌سازد.
 * برای تعویض دیتابیس باید همین کلاس را ویرایش کرد ← نقض DIP.
 */
final class UserController
{
    private MySQLDatabase $database;

    public function __construct()
    {
        // وابستگی سخت: کنترلرِ سطح‌بالا، از سطح‌پایین new می‌گیرد
        $this->database = new MySQLDatabase();
    }

    public function showProfile(int $userId): string
    {
        return $this->database->query("SELECT * FROM users WHERE id = {$userId}");
    }
}
