<?php
// مثال ۱۹: Repository System (#128) — جداسازی لایه‌ی داده
// اجرا: php examples/19_repository.php

interface Repository
{
    public function create(array $data): array;
    public function find(int $id): ?array;
    /** @return array<string, mixed> شامل data + meta */
    public function all(array $options = []): array;
    public function update(int $id, array $changes): ?array;
    public function delete(int $id): bool;
}

final class InMemoryRepository implements Repository
{
    private array $items = [];
    private int $nextId = 1;
    private array $trashed = [];                       // Soft Delete (#147)

    public function create(array $data): array
    {
        $item = array_merge($data, [
            'id' => $this->nextId++,
            'createdAt' => date('c'), 'updatedAt' => null,
        ]);
        $this->items[$item['id']] = $item;
        return $item;
    }

    public function find(int $id): ?array
    {
        if (!isset($this->items[$id]) || isset($this->trashed[$id])) return null;
        return $this->items[$id];
    }

    public function all(array $options = []): array
    {
        $items = array_values(array_filter(
            $this->items,
            fn ($id) => !isset($this->trashed[$id]),
            ARRAY_FILTER_USE_KEY
        ));
        // Filtering (#141):
        foreach (($options['filter'] ?? []) as $key => $value) {
            $items = array_values(array_filter($items, fn ($it) => ($it[$key] ?? null) === $value));
        }
        // Sorting (#142):
        if (($by = $options['sort']['by'] ?? null)) {
            $dir = ($options['sort']['dir'] ?? 'asc') === 'desc' ? -1 : 1;
            usort($items, fn ($a, $b) => (($a[$by] ?? '') <=> ($b[$by] ?? '')) * $dir);
        }
        // Pagination (#138):
        $total = count($items);
        $page = max(1, (int) ($options['page'] ?? 1));
        $perPage = max(1, (int) ($options['perPage'] ?? 10));
        $data = array_slice($items, ($page - 1) * $perPage, $perPage);
        return ['data' => $data, 'meta' => [
            'total' => $total, 'page' => $page,
            'perPage' => $perPage, 'lastPage' => (int) ceil($total / $perPage) ?: 1,
        ]];
    }

    public function update(int $id, array $changes): ?array
    {
        if (!isset($this->items[$id]) || isset($this->trashed[$id])) return null;
        $this->items[$id] = array_merge($this->items[$id], $changes, ['updatedAt' => date('c')]);
        return $this->items[$id];
    }

    public function delete(int $id): bool               // Soft Delete
    {
        if (!isset($this->items[$id])) return false;
        $this->trashed[$id] = true;
        return true;
    }

    public function restore(int $id): bool { unset($this->trashed[$id]); return isset($this->items[$id]); }
}

// ---------------- استفاده ----------------
$articles = new InMemoryRepository();
$articles->create(['title' => 'آموزش PHP', 'category' => 'backend', 'views' => 320]);
$articles->create(['title' => 'آموزش Go',   'category' => 'backend', 'views' => 180]);
$articles->create(['title' => 'آموزش CSS',  'category' => 'frontend', 'views' => 90]);

$result = $articles->all(['filter' => ['category' => 'backend'], 'sort' => ['by' => 'views', 'dir' => 'desc']]);
foreach ($result['data'] as $a) echo $a['title'], " ({$a['views']})\n";
echo "total={$result['meta']['total']}\n";

$articles->delete(1);
echo "بعد از soft delete، find(1)=", var_export($articles->find(1) !== null, true), "\n";
$articles->restore(1);
echo "بعد از restore, find(1)=", var_export($articles->find(1) !== null, true), "\n";

// Repository یعنی: کنترلر فقط با قرارداد کار می‌کند؛ فردا MySQLRepository
// بنویسید (همان interface) هیچ کد دیگری عوض نمی‌شود.
