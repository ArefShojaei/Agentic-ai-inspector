<?php

declare(strict_types=1);

/**
 * دموی مینیمال Active Record — بدون هیچ وابستگی؛ همه‌چیز در یک فایل.
 * یک «جدول» آرایه‌ای ساده + مدلی که خودش را ذخیره و بازیابی می‌کند.
 */

/** دیتابیس آرایه‌ای ساده */
final class ArrayTable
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

    public function find(int $id): ?array
    {
        return $this->rows[$id] ?? null;
    }

    public function update(int $id, array $changes): void
    {
        if (isset($this->rows[$id])) {
            $this->rows[$id] = array_merge($this->rows[$id], $changes);
        }
    }
}

/** مدل Active Record: خودش ذخیره/خواندن خودش را انجام می‌دهد */
final class Task
{
    private static ArrayTable $table;

    public function __construct(
        public ?int $id, // بعد از درج توسط دیتابیس پر می‌شود
        public string $title,
    ) {
    }

    public static function useTable(ArrayTable $table): void
    {
        self::$table = $table;
    }

    /** خواندن یک رکورد و ساخت شیء */
    public static function find(int $id): ?self
    {
        $row = self::$table->find($id);

        return $row === null ? null : new self($id, $row['title']);
    }

    /** ذخیره‌ی خودش: درج یا به‌روزرسانی */
    public function save(): void
    {
        if ($this->id === null) {
            $this->id = self::$table->insert(['title' => $this->title]);

            return;
        }
        self::$table->update($this->id, ['title' => $this->title]);
    }
}

// ----- اجرای دمو -----
$table = new ArrayTable();
Task::useTable($table);

// ساخت و ذخیره: خود شیء خودش را ذخیره می‌کند
$task = new Task(null, 'یادگیری الگوهای POEAA');
$task->save();
echo "ثبت شد با شناسه: {$task->id}\n";

$task->title = 'یادگیری عمیق Active Record';
$task->save();

$loaded = Task::find(1);
echo "بعد از خواندن مجدد: {$loaded->title}\n";
