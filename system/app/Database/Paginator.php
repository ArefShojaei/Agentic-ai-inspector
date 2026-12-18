<?php

/**
 * صفحه‌بندی (Pagination)
 * --------------------------
 * تقسیم نتایج به صفحه‌های کوچک؛ چون ۱۰هزار پست را در یک پاسخ نفرستیم!
 *
 * دو رویکرد رایج:
 *   ۱) Offset: ?page=2&per_page=15  → LIMIT 15 OFFSET 15
 *      ساده؛ ولی در صفحات عمیق کند است (باید از اول بشمارد)
 *   ۲) Cursor: ?cursor=eyJpZCI6MTUwfQ==  → WHERE id > 150 LIMIT 15
 *      سریع و پایدار (حتی وقتی ردیف جدید وسط اضافه می‌شود) — همان که اینستاگرام/توییچ استفاده می‌کنند
 *
 * این کلاس هر دو را پشتیبانی می‌کند.
 *
 * خروجی صفحه‌بندی به API:
 * {
 *   "data": [...],
 *   "meta": {"current_page": 2, "per_page": 15, "total": 240, "last_page": 16}
 * }
 */

declare(strict_types=1);

namespace App\Database;

final class Paginator
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    /**
     * صفحه‌بندی Offset-based (کلاسیک)
     *
     * @param int $page شماره صفحه (از ۱)
     * @param int $perPage تعداد آیتم در هر صفحه
     * @return array{data: array, meta: array}
     */
    public function paginate(string $table, int $page = 1, int $perPage = 15, string $orderBy = 'id', string $direction = 'desc', array $where = []): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $query = $this->newQuery($table);
        foreach ($where as $column => $value) {
            $query->where($column, $value);
        }

        $total = $query->count();
        $rows = $this->newQuery($table);
        foreach ($where as $column => $value) {
            $rows->where($column, $value);
        }

        $data = $rows
            ->orderBy($orderBy, $direction)
            ->limit($perPage)
            ->offset($offset)
            ->get();

        return [
            'data' => $data,
            'meta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => (int) ceil($total / $perPage),
                'has_more' => $offset + count($data) < $total,
            ],
        ];
    }

    /**
     * صفحه‌بندی Cursor-based (برای feedهای بی‌نهایت مثل اینستاگرام)
     *
     * cursor یک base64 از last-seen id است؛ صفحه‌ی بعد یعنی idهای کوچکتر.
     *
     * @return array{data: array, meta: array}
     */
    public function cursorPaginate(string $table, ?string $cursor = null, int $perPage = 15, string $orderBy = 'id', array $where = []): array
    {
        $perPage = max(1, min(100, $perPage));

        // دیکود cursor → مقدار id قبلی
        $lastId = null;
        if ($cursor !== null) {
            $decoded = json_decode((string) base64_decode($cursor, true), true);
            $lastId = is_array($decoded) ? ($decoded['id'] ?? null) : null;
        }

        $query = $this->newQuery($table);
        foreach ($where as $column => $value) {
            $query->where($column, $value);
        }

        if ($lastId !== null) {
            $query->where($orderBy, '<', (int) $lastId);
        }

        $data = $query
            ->orderBy($orderBy, 'desc')
            ->limit($perPage + 1) // یکی بیشتر می‌گیریم تا بفهمیم صفحه‌ی بعدی هست یا نه
            ->get();

        $hasMore = count($data) > $perPage;
        $data = array_slice($data, 0, $perPage);

        // ساخت cursor برای صفحه‌ی بعد از آخرین آیتم این صفحه
        $nextCursor = null;
        if ($hasMore && $data !== []) {
            $lastRow = end($data);
            $nextCursor = base64_encode((string) json_encode(['id' => $lastRow[$orderBy]]));
        }

        return [
            'data' => $data,
            'meta' => [
                'per_page' => $perPage,
                'has_more' => $hasMore,
                'next_cursor' => $nextCursor,
            ],
        ];
    }

    private function newQuery(string $table): QueryBuilder
    {
        return new QueryBuilder($this->connection, $table);
    }
}
