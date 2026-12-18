<?php

declare(strict_types=1);

require_once __DIR__ . '/SelectQuery.php';

/**
 * Builder (سازنده): گام‌به‌گام کوئری می‌چیند.
 * هر متد $this برمی‌گرداند تا فراخوانی‌ها زنجیره‌ای شوند؛
 * هیچ متدی SQL تولید نمی‌کند — تولید فقط در build() و داخل محصول.
 */
final class QueryBuilder
{
    /** @var list<string> */
    private const ALLOWED_OPERATORS = ['=', '!=', '>', '<', '>=', '<=', 'LIKE'];

    /** @var array<int, string> */
    private array $columns = ['*'];

    private string $table = '';

    /** @var array<int, array{column: string, operator: string, value: string}> */
    private array $where = [];

    /** @var array<int, array{column: string, direction: 'ASC'|'DESC'}> */
    private array $orderBy = [];

    private ?int $limit = null;

    public function select(string ...$columns): self
    {
        $this->columns = $columns === [] ? ['*'] : array_values($columns);

        return $this;
    }

    public function from(string $table): self
    {
        $this->table = $table;

        return $this;
    }

    public function where(string $column, string $operator, string|int $value): self
    {
        if (!in_array($operator, self::ALLOWED_OPERATORS, true)) {
            throw new InvalidArgumentException("عملگر نامعتبر: {$operator}");
        }

        $this->where[] = [
            'column'   => $column,
            'operator' => $operator,
            'value'    => (string) $value,
        ];

        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $direction = strtoupper($direction);

        if ($direction !== 'ASC' && $direction !== 'DESC') {
            throw new InvalidArgumentException("جهت مرتب‌سازی نامعتبر: {$direction}");
        }

        $this->orderBy[] = ['column' => $column, 'direction' => $direction];

        return $this;
    }

    public function limit(int $count): self
    {
        if ($count < 1) {
            throw new InvalidArgumentException('LIMIT باید حداقل ۱ باشد');
        }

        $this->limit = $count;

        return $this;
    }

    /** نقطه‌ی ساخت: از اینجا به بعد کوئری read-only است */
    public function build(): SelectQuery
    {
        if ($this->table === '') {
            throw new RuntimeException('FROM قبل از build الزامی است');
        }

        return new SelectQuery(
            columns: $this->columns,
            table: $this->table,
            where: $this->where,
            orderBy: $this->orderBy,
            limit: $this->limit,
        );
    }
}
