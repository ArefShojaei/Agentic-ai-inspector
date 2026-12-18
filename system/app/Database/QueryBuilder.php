<?php

/**
 * سازنده‌ی کوئری (Query Builder)
 * ---------------------------------
 * کوئری SQL را به‌صورت زنجیره‌ای (Fluent) می‌سازد:
 *
 *   DB::table('posts')
 *      ->select(['id', 'title'])
 *      ->where('status', 'published')
 *      ->where('views', '>', 100)
 *      ->orderBy('created_at', 'desc')
 *      ->limit(10)
 *      ->get();
 *
 * چرا Query Builder وقتی SQL بلدیم؟
 *   ۱) امنیت: مقادیر به‌صورت خودکار bind می‌شوند (ضد SQL Injection)
 *   ۲) خوانایی: شرطهای داینامیک با if ساده ساخته می‌شوند
 *   ۳) انتزاع: کد مستقل از دیتابیس می‌ماند (قابل حمل)
 *
 * نکته‌ی الگو:
 *   هر متد $this برمی‌گرداند تا زنجیره ادامه پیدا کند (Fluent Interface / Builder)
 */

declare(strict_types=1);

namespace App\Database;

use RuntimeException;

final class QueryBuilder
{
    private array $columns = ['*'];
    private array $wheres = [];
    private array $bindings = [];
    private array $orders = [];
    private ?int $limit = null;
    private ?int $offset = null;
    private array $joins = [];
    private array $groupBy = [];
    private ?string $having = null;

    public function __construct(
        private readonly Connection $connection,
        private readonly string $table,
    ) {
    }

    // ---------------- ساخت کوئری ----------------

    public function select(array $columns): self
    {
        $this->columns = $columns;
        return $this;
    }

    /** شرط ساده: where('status', 'published') یا where('views', '>', 100) */
    public function where(string $column, mixed $operator = null, mixed $value = null): self
    {
        // حالت دو آرگومان: where('status', 'published') → operator '='
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }

        $this->wheres[] = ['type' => 'basic', 'column' => $column, 'operator' => $operator];
        $this->bindings[] = $value;

        return $this;
    }

    /** whereIn('id', [1, 2, 3]) */
    public function whereIn(string $column, array $values): self
    {
        if ($values === []) {
            // شرط همیشه-غلط: چون SQL خالی IN () خطا می‌دهد
            $this->wheres[] = ['type' => 'raw', 'sql' => '1 = 0'];
            return $this;
        }

        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $this->wheres[] = ['type' => 'in', 'sql' => "{$column} IN ({$placeholders})"];
        foreach ($values as $value) {
            $this->bindings[] = $value;
        }

        return $this;
    }

    /** whereNull('deleted_at') — پایه‌ی Soft Delete */
    public function whereNull(string $column): self
    {
        $this->wheres[] = ['type' => 'null', 'sql' => "{$column} IS NULL"];
        return $this;
    }

    /** whereLike('title', '%php%') برای جستجو */
    public function whereLike(string $column, string $pattern): self
    {
        $this->wheres[] = ['type' => 'basic', 'column' => $column, 'operator' => 'LIKE'];
        $this->bindings[] = $pattern;
        return $this;
    }

    public function join(string $table, string $first, string $operator, string $second): self
    {
        $this->joins[] = "JOIN {$table} ON {$first} {$operator} {$second}";
        return $this;
    }

    public function leftJoin(string $table, string $first, string $operator, string $second): self
    {
        $this->joins[] = "LEFT JOIN {$table} ON {$first} {$operator} {$second}";
        return $this;
    }

    public function orderBy(string $column, string $direction = 'asc'): self
    {
        $direction = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';
        $this->orders[] = "{$column} {$direction}";
        return $this;
    }

    public function groupBy(string ...$columns): self
    {
        $this->groupBy = array_merge($this->groupBy, $columns);
        return $this;
    }

    public function having(string $sql): self
    {
        $this->having = $sql;
        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limit = max(0, $limit);
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = max(0, $offset);
        return $this;
    }

    // ---------------- اجرای کوئری ----------------

    /** همه‌ی ردیف‌ها */
    public function get(): array
    {
        return $this->connection->select($this->toSql(), $this->bindings);
    }

    /** اولین ردیف یا null */
    public function first(): ?array
    {
        return $this->connection->selectOne($this->toSql(), $this->bindings);
    }

    /** شمارش ردیف‌ها */
    public function count(): int
    {
        $this->columns = ['COUNT(*) AS aggregate'];
        $row = $this->connection->selectOne($this->toSql(), $this->bindings);
        return (int) ($row['aggregate'] ?? 0);
    }

    /** آیا ردیفی با این شرط‌ها هست؟ */
    public function exists(): bool
    {
        return $this->count() > 0;
    }

    /** درج و برگرداندن id */
    public function insert(array $data): int
    {
        $columns = array_keys($data);
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->table,
            implode(', ', $columns),
            $placeholders,
        );

        $this->connection->execute($sql, array_values($data));
        return $this->connection->lastInsertId();
    }

    /** به‌روزرسانی ردیف‌های منطبق */
    public function update(array $data): int
    {
        $sets = implode(', ', array_map(static fn(string $c): string => "{$c} = ?", array_keys($data)));

        $sql = "UPDATE {$this->table} SET {$sets}";
        $bindings = array_merge(array_values($data), $this->bindings);

        $sql .= $this->compileWheres();
        $sql .= $this->compileOrderLimit();

        return $this->connection->execute($sql, $bindings);
    }

    /** حذف ردیف‌های منطبق */
    public function delete(): int
    {
        $sql = "DELETE FROM {$this->table}";
        $sql .= $this->compileWheres();
        $sql .= $this->compileOrderLimit();

        return $this->connection->execute($sql, $this->bindings);
    }

    // ---------------- کامپایل SQL ----------------

    /** ساخت SQL نهایی SELECT */
    public function toSql(): string
    {
        $sql = sprintf('SELECT %s FROM %s', implode(', ', $this->columns), $this->table);

        if ($this->joins !== []) {
            $sql .= ' ' . implode(' ', $this->joins);
        }

        $sql .= $this->compileWheres();

        if ($this->groupBy !== []) {
            $sql .= ' GROUP BY ' . implode(', ', $this->groupBy);
            if ($this->having !== null) {
                $sql .= " HAVING {$this->having}";
            }
        }

        $sql .= $this->compileOrderLimit();

        return $sql;
    }

    private function compileWheres(): string
    {
        if ($this->wheres === []) {
            return '';
        }

        $parts = [];
        foreach ($this->wheres as $where) {
            $parts[] = match ($where['type']) {
                'basic' => "{$where['column']} {$where['operator']} ?",
                'in' => $where['sql'],
                'null' => $where['sql'],
                'raw' => $where['sql'],
                default => throw new RuntimeException('Unknown where type.'),
            };
        }

        return ' WHERE ' . implode(' AND ', $parts);
    }

    private function compileOrderLimit(): string
    {
        $sql = '';

        if ($this->orders !== []) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orders);
        }

        if ($this->limit !== null) {
            $sql .= " LIMIT {$this->limit}";
        }

        if ($this->offset !== null) {
            $sql .= " OFFSET {$this->offset}";
        }

        return $sql;
    }

    /** مقدارهای bind شده (برای دیباگ) */
    public function getBindings(): array
    {
        return $this->bindings;
    }
}
