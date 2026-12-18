<?php

declare(strict_types=1);

/**
 * دیتابیس درون‌حافظه (In-Memory) — جایگزین ساده‌ی PDO برای آموزش.
 * هر عملیات، یک کوئری شبه‌SQL در لاگ ثبت می‌کند تا بتوانیم تعداد کوئری‌ها را بشماریم.
 * در دنیای واقعی همین متدها با PDO/MySQL پیاده می‌شوند.
 */
final class InMemoryDatabase
{
    /** @var array<string, array<int, array<string, mixed>>> جدول‌ها به‌صورت آرایه‌ی associativa با کلید id */
    private array $tables = [];

    /** @var string[] لاگ کوئری‌های اجراشده */
    private array $queryLog = [];

    /** ساخت جدول جدید */
    public function createTable(string $name): void
    {
        $this->tables[$name] = [];
    }

    /** درج رکورد؛ شناسه‌ی خودکار برمی‌گرداند (مثل AUTO_INCREMENT) */
    public function insert(string $table, array $row): int
    {
        $id = ($this->tables[$table] === []) ? 1 : (max(array_keys($this->tables[$table])) + 1);
        $row['id'] = $id;
        $this->tables[$table][$id] = $row;
        $this->log('INSERT INTO ' . $table . ' (...) VALUES (...)');
        return $id;
    }

    /** انتخاب همه/رکوردهای منطبق روی شرط */
    public function select(string $table, ?callable $where = null): array
    {
        $this->log('SELECT * FROM ' . $table);
        $rows = array_values($this->tables[$table]);
        return $where === null ? $rows : array_values(array_filter($rows, $where));
    }

    /** انتخاب با شناسه */
    public function selectById(string $table, int $id): ?array
    {
        $this->log("SELECT * FROM {$table} WHERE id = {$id}");
        return $this->tables[$table][$id] ?? null;
    }

    /** به‌روزرسانی رکورد با شناسه */
    public function update(string $table, int $id, array $changes): void
    {
        $this->log("UPDATE {$table} SET ... WHERE id = {$id}");
        if (isset($this->tables[$table][$id])) {
            $this->tables[$table][$id] = array_merge($this->tables[$table][$id], $changes);
        }
    }

    /** حذف رکورد با شناسه */
    public function delete(string $table, int $id): void
    {
        $this->log("DELETE FROM {$table} WHERE id = {$id}");
        unset($this->tables[$table][$id]);
    }

    /** شمارش رکوردهای یک جدول */
    public function count(string $table, ?callable $where = null): int
    {
        return count($this->select($table, $where));
    }

    /** لاگ یک کوئری */
    public function log(string $sql): void
    {
        $this->queryLog[] = $sql;
    }

    /** @return string[] همه‌ی کوئری‌های اجراشده */
    public function queryLog(): array
    {
        return $this->queryLog;
    }

    /** تعداد کوئری‌های اجراشده */
    public function queryCount(): int
    {
        return count($this->queryLog);
    }

    /** صفر کردن لاگ (برای اندازه‌گیری بخش‌های مختلف) */
    public function resetLog(): void
    {
        $this->queryLog = [];
    }

    /**
     * تراکنش: قبل از شروع از کل داده‌ها عکس (snapshot) می‌گیرد؛
     * اگر داخل callback استثنا پرت شود، همه‌چیز به حالت قبل برمی‌گردد (ROLLBACK).
     */
    public function transaction(callable $fn): mixed
    {
        $this->log('BEGIN TRANSACTION');
        $snapshot = $this->tables;

        try {
            $result = $fn($this);
            $this->log('COMMIT');

            return $result;
        } catch (Throwable $e) {
            $this->tables = $snapshot; // بازگرداندن وضعیت قبل از تراکنش
            $this->log('ROLLBACK');
            throw $e;
        }
    }
}
