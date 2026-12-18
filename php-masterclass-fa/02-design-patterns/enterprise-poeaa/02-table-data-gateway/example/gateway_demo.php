<?php

declare(strict_types=1);

/**
 * دموی مینیمال Table Data Gateway — همه‌چیز در یک فایل.
 * یک Gateway تمام دسترسی‌های جدول «articles» را در خود جمع می‌کند.
 */

/** جدول آرایه‌ای ساده */
final class ArticlesTable
{
    /** @var array<int, array<string, mixed>> */
    private array $rows = [];
    private int $nextId = 1;

    public function insert(array $row): int
    {
        $id = $this->nextId++;
        $row['id'] = $id;
        $this->rows[$id] = $row;

        return $id;
    }

    public function all(): array
    {
        return array_values($this->rows);
    }

    public function byId(int $id): ?array
    {
        return $this->rows[$id] ?? null;
    }
}

/** درگاه جدول مقالات: تنها نقطه‌ی تماس با «دیتابیس» */
final class ArticleGateway
{
    public function __construct(
        private readonly ArticlesTable $table,
    ) {
    }

    public function insert(string $title, string $author): int
    {
        return $this->table->insert(['title' => $title, 'author' => $author]);
    }

    public function findAll(): array
    {
        return $this->table->all();
    }

    public function findById(int $id): ?array
    {
        return $this->table->byId($id);
    }
}

// ----- اجرای دمو -----
$table = new ArticlesTable();
$gateway = new ArticleGateway($table);

$gateway->insert('الگوهای POEAA', 'Martin Fowler');
$gateway->insert('تمیزکاری کد', 'Robert Martin');

foreach ($gateway->findAll() as $row) {
    echo "{$row['id']}) {$row['title']} — {$row['author']}\n";
}

$one = $gateway->findById(1);
echo "پیدا شد: {$one['title']}\n";
echo 'تعداد کل: ' . count($gateway->findAll()) . "\n";
