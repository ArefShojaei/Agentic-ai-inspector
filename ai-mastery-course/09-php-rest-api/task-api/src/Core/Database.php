<?php

// Database: shared SQLite connection (singleton) + first-run bootstrap with seed data.
// دیتابیس: اتصال مشترک SQLite (سینگلتون) + راه‌اندازی اولیه با داده نمونه در اولین اجرا.

declare(strict_types=1);

namespace Api\Core;

use PDO;

final class Database
{
    private static ?PDO $pdo = null;

    // Return the shared PDO connection, creating (and bootstrapping) it on first use
    // اتصال مشترک PDO را برمی‌گرداند و در اولین استفاده می‌سازد (و راه‌اندازی می‌کند)
    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $dir = dirname(DB_PATH);

            // The data directory may not exist on a fresh clone
            // پوشه data ممکن است در یک کلون تازه وجود نداشته باشد
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }

            self::$pdo = new PDO('sqlite:' . DB_PATH, null, null, [
                // Errors must throw exceptions, never fail silently
                // خطاها باید exception بدهند، نه شکست بی‌صدا
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
            self::bootstrap(self::$pdo);
        }

        return self::$pdo;
    }

    // Create tables and insert seed rows on the very first run
    // در همان اولین اجرا جدول‌ها را می‌سازد و رکوردهای نمونه را درج می‌کند
    private static function bootstrap(PDO $pdo): void
    {
        // Note: SQLite needs single quotes around 'now'; double quotes mean "identifier"
        // نکته: SQLite تک‌کوتیشن می‌خواهد؛ دابل‌کوتیشن یعنی «نام ستون»
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT (datetime('now'))
            )"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS tasks (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                status TEXT NOT NULL DEFAULT 'todo' CHECK (status IN ('todo', 'doing', 'done')),
                created_at TEXT NOT NULL DEFAULT (datetime('now')),
                updated_at TEXT NOT NULL DEFAULT (datetime('now')),
                FOREIGN KEY (user_id) REFERENCES users(id)
            )"
        );

        // Seed only when the database is still empty
        // فقط وقتی دیتابیس هنوز خالی است داده نمونه می‌ریزیم
        $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($count > 0) {
            return;
        }

        $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)')->execute(
            ['سارا محمدی', 'sara@example.com', password_hash('password123', PASSWORD_DEFAULT)]
        );
        $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)')->execute(
            ['علی رضایی', 'ali@example.com', password_hash('password123', PASSWORD_DEFAULT)]
        );

        // 4 tasks for Sara (id 1) and 2 tasks for Ali (id 2)
        // ۴ تسک برای سارا (شناسه ۱) و ۲ تسک برای علی (شناسه ۲)
        $seed = [
            [1, 'نوشتن مستندات API', 'مستندات endpointهای تسک را کامل کن', 'doing'],
            [1, 'مرور کد فاز احراز هویت', 'diff شاخه auth را با دوستت مرور کن', 'todo'],
            [1, 'آماده‌سازی دموی پنج‌شنبه', 'دمو را دو بار تمرین کن و زمانش را بگیر', 'todo'],
            [1, 'خرید دامنه برای سرویس', 'دامنه .dev را تمدید کن', 'done'],
            [2, 'طراحی لوگوی محصول', 'سه پیش‌نمایش اولیه بده', 'doing'],
            [2, 'تماس با تیم مارکتینگ', 'درباره تاریخ انتشار هماهنگ کن', 'done'],
        ];
        $stmt = $pdo->prepare('INSERT INTO tasks (user_id, title, description, status) VALUES (?, ?, ?, ?)');
        foreach ($seed as $row) {
            $stmt->execute($row);
        }
    }
}
