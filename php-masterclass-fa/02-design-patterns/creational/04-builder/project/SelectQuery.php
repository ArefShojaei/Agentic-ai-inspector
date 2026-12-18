<?php

declare(strict_types=1);

/**
 * محصول (Product): کوئری SELECT آماده — از این مرحله به بعد تغییرناپذیر است
 */
final class SelectQuery
{
    /**
     * @param array<int, string> $columns
     * @param array<int, array{column: string, operator: string, value: string}> $where
     * @param array<int, array{column: string, direction: 'ASC'|'DESC'}> $orderBy
     */
    public function __construct(
        public readonly array $columns,
        public readonly string $table,
        public readonly array $where,
        public readonly array $orderBy,
        public readonly ?int $limit,
    ) {
    }

    /** تولید رشته‌ی SQL — تنها جایی که قواعد نگارشی با هم ترکیب می‌شوند */
    public function toSql(): string
    {
        $sql = sprintf('SELECT %s', implode(', ', $this->columns));
        $sql .= sprintf(' FROM %s', $this->table);

        if ($this->where !== []) {
            $conditions = [];

            foreach ($this->where as $clause) {
                // مقدار با quote می‌شود تا کوئری‌ها برای آموزش امن بمانند
                $conditions[] = sprintf('%s %s %s', $clause['column'], $clause['operator'], $this->quote($clause['value']));
            }

            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        if ($this->orderBy !== []) {
            $orders = [];

            foreach ($this->orderBy as $order) {
                $orders[] = sprintf('%s %s', $order['column'], $order['direction']);
            }

            $sql .= ' ORDER BY ' . implode(', ', $orders);
        }

        if ($this->limit !== null) {
            $sql .= sprintf(' LIMIT %d', $this->limit);
        }

        return $sql;
    }

    private function quote(string $value): string
    {
        return "'" . str_replace("'", "''", $value) . "'";
    }
}
