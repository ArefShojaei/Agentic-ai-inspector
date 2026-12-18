<?php

/**
 * مدیر طرح‌واره (Schema Builder)
 * ---------------------------------
 * ساخت و تغییر جداول دیتابیس با کد PHP به‌جای نوشتن SQL خام:
 *
 *   $schema->create('posts', function (Blueprint $table) {
 *       $table->id();
 *       $table->string('title');
 *       $table->text('body')->nullable();
 *       $table->timestamps();  // created_at + updated_at
 *   });
 *
 * نکته‌ی آموزشی:
 *   این همان کاری است که Migrationهای لاراول انجام می‌دهند؛
 *   هدف: «نسخه‌بندی ساختار دیتابیس» مثل نسخه‌بندی کد.
 *
 * چرا Blueprint؟
 *   SQL زبان خوبی برای این کار نیست وقتی می‌خواهی بین SQLite و MySQL
 *  便携 باشد؛ Blueprint تفاوت‌های نوع داده را مخفی می‌کند.
 */

declare(strict_types=1);

namespace App\Database;

class Schema
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    /** دسترسی به Connection برای اجرای SQL خام (ایندکس‌ها در migrationها) */
    public function connection(): Connection
    {
        return $this->connection;
    }

    /** ساخت جدول جدید */
    public function create(string $table, callable $callback): void
    {
        $blueprint = new Blueprint();
        $callback($blueprint);

        $sql = sprintf('CREATE TABLE IF NOT EXISTS %s (%s)', $table, $blueprint->toSql());
        $this->connection->execute($sql);
    }

    /** حذف جدول */
    public function drop(string $table): void
    {
        $this->connection->execute("DROP TABLE IF EXISTS {$table}");
    }

    /** حذف در صورت وجود (برای rollback) */
    public function dropIfExists(string $table): void
    {
        $this->drop($table);
    }

    /** آیا جدول وجود دارد؟ */
    public function hasTable(string $table): bool
    {
        $row = $this->connection->selectOne(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name = ?",
            [$table]
        );
        return $row !== null;
    }

    /** لیست نام ستون‌های یک جدول */
    public function columns(string $table): array
    {
        $rows = $this->connection->select("PRAGMA table_info({$table})");
        return array_map(static fn(array $row): string => (string) $row['name'], $rows);
    }
}
