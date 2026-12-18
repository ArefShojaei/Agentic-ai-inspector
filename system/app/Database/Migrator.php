<?php

/**
 * سیستم Migration (مهاجرت‌های دیتابیس)
 * ------------------------------------------
 * «نسخه‌بندی ساختار دیتابیس» — همگام با کد.
 *
 * سناریوی واقعی:
 *   یک ستون جدید (bio) به جدول users اضافه کردی؛ حالا چه؟
 *   روی لپ‌تاپت جدول را دستی می‌سازی؟ روی سرور چی؟ روی سرور هم‌تیمی‌ها؟
 *
 * راه‌حل: هر تغییر ساختاری یک «Migration» است — یک کلاس با دو متد:
 *   up()   → اجرای تغییر (CREATE TABLE / ALTER ...)
 *   down() → بازگشت تغییر (DROP / ...)
 *
 * Migrator جدول migrations را نگه می‌دارد تا بداند کدام‌ها اجرا شده‌اند.
 *
 * اجرا: php console migrate  → همه‌ی migrationهای اجرانشده اجرا می‌شوند
 * بازگشت: php console migrate:rollback → آخرین batch برمی‌گردد
 */

declare(strict_types=1);

namespace App\Database;

use RuntimeException;

class Migrator
{
    public function __construct(
        private readonly Connection $connection,
        private readonly Schema $schema,
        private readonly string $migrationsPath,
    ) {
        $this->ensureMigrationsTable();
    }

    /** جدول ثبت migrationهای اجراشده */
    private function ensureMigrationsTable(): void
    {
        $this->schema->create('migrations', function (Blueprint $table): void {
            $table->id();
            $table->string('migration')->unique();
            $table->integer('batch');
        });
    }

    /** همه‌ی فایل‌های migration موجود در پوشه */
    public function getMigrationFiles(): array
    {
        $files = glob($this->migrationsPath . '/*.php') ?: [];
        sort($files);
        return $files;
    }

    /** لیست migrationهای اجراشده از جدول migrations */
    public function getRan(): array
    {
        return array_map(
            static fn(array $row): string => (string) $row['migration'],
            $this->connection->select('SELECT migration FROM migrations ORDER BY id')
        );
    }

    /**
     * اجرای migrationهای جدید.
     * @return array نام migrationهایی که اجرا شدند
     */
    public function migrate(): array
    {
        $ran = $this->getRan();
        $pending = array_filter(
            $this->getMigrationFiles(),
            static fn(string $file): bool => !in_array(basename($file, '.php'), $ran, true)
        );

        if ($pending === []) {
            return []; // همه‌چیز به‌روز است
        }

        $batch = (int) ($this->connection->selectOne('SELECT COALESCE(MAX(batch), 0) + 1 AS next FROM migrations')['next'] ?? 1);
        $migrated = [];

        foreach ($pending as $file) {
            $name = basename($file, '.php');
            $migration = require $file;

            if (!is_object($migration) || !method_exists($migration, 'up')) {
                throw new RuntimeException("Migration [{$name}] must return an object with up()/down() methods.");
            }

            $migration->up();  // اجرای تغییر

            $this->connection->execute(
                'INSERT INTO migrations (migration, batch) VALUES (?, ?)',
                [$name, $batch]
            );
            $migrated[] = $name;
        }

        return $migrated;
    }

    /**
     * بازگشت آخرین batch (با متد down).
     * @return array نام migrationهایی که بازگردانده شدند
     */
    public function rollback(): array
    {
        $lastBatch = (int) ($this->connection->selectOne('SELECT COALESCE(MAX(batch), 0) AS b FROM migrations')['b'] ?? 0);

        if ($lastBatch === 0) {
            return [];
        }

        $rows = $this->connection->select(
            'SELECT migration FROM migrations WHERE batch = ? ORDER BY id DESC',
            [$lastBatch]
        );

        $rolledBack = [];
        foreach ($rows as $row) {
            $name = (string) $row['migration'];
            $file = $this->migrationsPath . '/' . $name . '.php';

            if (is_file($file)) {
                $migration = require $file;
                if (method_exists($migration, 'down')) {
                    $migration->down();
                }
            }

            $this->connection->execute('DELETE FROM migrations WHERE migration = ?', [$name]);
            $rolledBack[] = $name;
        }

        return $rolledBack;
    }

    /** وضعیت: اجراشده / در انتظار */
    public function status(): array
    {
        $ran = $this->getRan();
        $status = [];

        foreach ($this->getMigrationFiles() as $file) {
            $name = basename($file, '.php');
            $status[] = [
                'migration' => $name,
                'ran' => in_array($name, $ran, true),
            ];
        }

        return $status;
    }
}
