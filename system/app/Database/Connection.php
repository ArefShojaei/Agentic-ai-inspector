<?php

/**
 * اتصال دیتابیس (Database Connection)
 * ---------------------------------------
 * با PDO کار می‌کند و در این نسخه‌ی آموزشی SQLite پشتیبانی می‌شود؛
 * ولی کلاس‌ها طوری نوشته شده‌اند که درایور MySQL/PostgreSQL هم بعداً
 * با یک adapter اضافه شود (mysql در php شما فعال است، فقط DSN عوض می‌شود).
 *
 * نکته‌های امنیتی مهم (که در همه‌ی QueryBuilderها رعایت شده):
 *   ۱) Prepared Statements → ورودی کاربر هرگز داخل متن SQL نمی‌رود
 *   ۲) ATTR_EMULATE_PREPARES=false → کوئری واقعاً در دیتابیس preprare می‌شود
 *   ۳) ERRMODE_EXCEPTION → خطای SQL به Exception تبدیل می‌شود
 *
 * الگوی Singleton برای اتصال:
 *   در طول یک درخواست فقط یک اتصال می‌خواهیم (اتصال گران است).
 */

declare(strict_types=1);

namespace App\Database;

use PDO;
use RuntimeException;

final class Connection
{
    private ?PDO $pdo = null;

    public function __construct(
        private readonly string $driver = 'sqlite',
        private readonly string $database = ':memory:',
        private readonly array $options = [],
    ) {
    }

    /**
     * ساخت آرایه‌ی DSN بر اساس درایور.
     * sqlite → فایل یا حافظه | mysql → host/database/name
     */
    public static function make(array $config): self
    {
        return new self(
            driver: $config['driver'] ?? 'sqlite',
            database: $config['database'] ?? ':memory:',
            options: $config['options'] ?? [],
        );
    }

    /** دسترسی به PDO (تنها بار اول اتصال برقرار می‌شود) */
    public function pdo(): PDO
    {
        if ($this->pdo === null) {
            $this->pdo = $this->createPdo();
        }
        return $this->pdo;
    }

    private function createPdo(): PDO
    {
        $dsn = match ($this->driver) {
            'sqlite' => "sqlite:{$this->database}",
            'mysql' => sprintf(
                'mysql:host=%s;dbname=%s;charset=utf8mb4',
                $this->options['host'] ?? '127.0.0.1',
                $this->options['database'] ?? 'app',
            ),
            'pgsql' => sprintf(
                'pgsql:host=%s;dbname=%s',
                $this->options['host'] ?? '127.0.0.1',
                $this->options['database'] ?? 'app',
            ),
            default => throw new RuntimeException("Unsupported driver [{$this->driver}]."),
        };

        $pdo = new PDO($dsn, $this->options['username'] ?? null, $this->options['password'] ?? null);

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

        // حالت‌های امنیتی SQLite
        if ($this->driver === 'sqlite') {
            $pdo->exec('PRAGMA foreign_keys = ON');
        }

        return $pdo;
    }

    /** اجرای کوئری با پارامترهای bound */
    public function statement(string $sql, array $bindings = []): \PDOStatement
    {
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($bindings);
        return $stmt;
    }

    /** SELECT و برگرداندن همه‌ی ردیف‌ها */
    public function select(string $sql, array $bindings = []): array
    {
        return $this->statement($sql, $bindings)->fetchAll();
    }

    /** SELECT یک ردیف */
    public function selectOne(string $sql, array $bindings = []): ?array
    {
        $row = $this->statement($sql, $bindings)->fetch();
        return $row === false ? null : $row;
    }

    /** INSERT / UPDATE / DELETE — تعداد ردیف‌های تأثیرگرفته را برمی‌گرداند */
    public function execute(string $sql, array $bindings = []): int
    {
        return $this->statement($sql, $bindings)->rowCount();
    }

    /** آخرین id درج‌شده */
    public function lastInsertId(): int
    {
        return (int) $this->pdo()->lastInsertId();
    }

    /** شروع تراکنش (مهم برای عملیات مالی/اتمیک) */
    public function beginTransaction(): void
    {
        $this->pdo()->beginTransaction();
    }

    public function commit(): void
    {
        if ($this->pdo()->inTransaction()) {
            $this->pdo()->commit();
        }
    }

    public function rollBack(): void
    {
        if ($this->pdo()->inTransaction()) {
            $this->pdo()->rollBack();
        }
    }

    /**
     * اجرای یک Closure داخل تراکنش؛ اگر Exception شد، rollback خودکار.
     * الگوی «Unit of Work»: همه‌ی تغییرات یا همه‌چیز، یا هیچ‌کدام.
     */
    public function transaction(callable $callback): mixed
    {
        $this->beginTransaction();
        try {
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }
}
