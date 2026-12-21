<?php

// Shared SQLite connection via PDO (singleton) + first-run table seeding
// اتصال مشترک SQLite با PDO (سینگلتون) + ساخت جدول در اولین اجرا

declare(strict_types=1);

namespace App\Core;

use PDO;

final class Database
{
    private static ?PDO $pdo = null;
    /** @var array<string, mixed> database settings / تنظیمات دیتابیس */
    private static array $config = [];

    // Store database settings (called once by App)
    // ذخیره تنظیمات دیتابیس (یک‌بار توسط App صدا زده می‌شود)
    public static function init(array $config): void
    {
        self::$config = $config;
    }

    // Return the shared PDO connection, creating it on first use
    // اتصال مشترک PDO را برمی‌گرداند و در اولین استفاده می‌سازد
    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            // Make sure the storage directory exists
            // مطمئن می‌شویم پوشه storage وجود دارد
            $dir = dirname((string) self::$config['path']);
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }

            self::$pdo = new PDO('sqlite:' . self::$config['path'], null, null, [
                // Errors must throw exceptions, never fail silently
                // خطاها باید exception بدهند، نه شکست بی‌صدا
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            self::seed(self::$pdo);
        }

        return self::$pdo;
    }

    // Create the products table and insert sample rows on first run
    // در اولین اجرا جدول products را می‌سازد و رکوردهای نمونه درج می‌کند
    private static function seed(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS products (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                price INTEGER NOT NULL
            )'
        );

        $count = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
        if ($count === 0) {
            $stmt = $pdo->prepare('INSERT INTO products (name, price) VALUES (?, ?)');
            foreach ([
                ['کتاب آموزش PHP', 250000],
                ['کیبورد مکانیکی', 1850000],
                ['ماوس گیمینگ', 950000],
                ['هدست بلوتوث', 1450000],
            ] as $row) {
                $stmt->execute($row);
            }
        }
    }
}
