<?php

declare(strict_types=1);

namespace Mini\Repository;

use RuntimeException;

/**
 * Repository System (#128) — in-memory با قرارداد آماده‌ی جایگزینی با MySQL
 * Pagination #138 · Filtering #141 · Sorting #142 · Soft Delete #147
 */
interface Repository
{
    public function create(array $data): array;
    public function find(int|string $id): ?array;
    public function all(array $options = []): array;   // ['data'=>, 'meta'=>]
    public function update(int|string $id, array $changes): ?array;
    public function delete(int|string $id): bool;      // soft delete
    public function restore(int|string $id): bool;
    public function count(): int;
}

class InMemoryRepository implements Repository
{
    /** @var array<int, array> */
    private array $items = [];
    private int $nextId = 1;
    /** @var array<int, true> */
    private array $trashed = [];

    public function __construct(private readonly ?string $guardClass = null) {}

    private static function key(int|string $id): int|string
    {
        return is_int($id) || preg_match('/^\d+$/', (string) $id) === 1 ? (int) $id : $id;
    }

    public function create(array $data): array
    {
        $item = array_merge($data, [
            'id' => $this->nextId++,
            'createdAt' => date('c'),
            'updatedAt' => null,
        ]);
        $this->items[$item['id']] = $item;
        return $item;
    }

    public function find(int|string $id): ?array
    {
        $k = self::key($id);
        if (!isset($this->items[$k]) || isset($this->trashed[$k])) return null;
        return $this->items[$k];
    }

    public function all(array $options = []): array
    {
        $items = array_values(array_filter(
            $this->items,
            fn (int $id): bool => !isset($this->trashed[$id]),
            ARRAY_FILTER_USE_KEY
        ));
        foreach (($options['filter'] ?? []) as $key => $value) {
            $items = array_values(array_filter(
                $items,
                fn (array $it): bool => ($it[$key] ?? null) === $value
            ));
        }
        if (($search = $options['search'] ?? null) && !empty($options['searchFields'])) {
            $search = mb_strtolower((string) $search);
            $items = array_values(array_filter(
                $items,
                function (array $it) use ($search, $options): bool {
                    foreach ($options['searchFields'] as $f) {
                        if (str_contains(mb_strtolower((string) ($it[$f] ?? '')), $search)) return true;
                    }
                    return false;
                }
            ));
        }
        if (($by = $options['sort']['by'] ?? null)) {
            $dir = ($options['sort']['dir'] ?? 'asc') === 'desc' ? -1 : 1;
            usort($items, function (array $a, array $b) use ($by, $dir): int {
                $av = $a[$by] ?? '';
                $bv = $b[$by] ?? '';
                return is_numeric($av) && is_numeric($bv)
                    ? (($av <=> $bv) * $dir)
                    : (strcmp((string) $av, (string) $bv) * $dir);
            });
        }
        $total = count($items);
        $page = max(1, (int) ($options['page'] ?? 1));
        $perPage = max(1, (int) ($options['perPage'] ?? 10));
        $data = array_slice($items, ($page - 1) * $perPage, $perPage);
        return [
            'data' => $data,
            'meta' => [
                'total' => $total, 'page' => $page, 'perPage' => $perPage,
                'lastPage' => (int) ceil($total / $perPage) ?: 1,
            ],
        ];
    }

    public function update(int|string $id, array $changes): ?array
    {
        $k = self::key($id);
        if (!isset($this->items[$k]) || isset($this->trashed[$k])) return null;
        $this->items[$k] = array_merge($this->items[$k], $changes, ['updatedAt' => date('c')]);
        return $this->items[$k];
    }

    public function delete(int|string $id): bool
    {
        $k = self::key($id);
        if (!isset($this->items[$k])) return false;
        $this->trashed[$k] = true;
        return true;
    }

    public function restore(int|string $id): bool
    {
        $k = self::key($id);
        if (!isset($this->items[$k])) return false;
        unset($this->trashed[$k]);
        return true;
    }

    public function count(): int
    {
        return count(array_filter(
            array_keys($this->items),
            fn (int $id): bool => !isset($this->trashed[$id])
        ));
    }
}
