<?php

declare(strict_types=1);

/**
 * مدل Product با سبک Active Record:
 * خودِ شیء دامنه، ذخیره و خواندن خودش را انجام می‌دهد.
 * دقت کنید SQL (یا معادل آن) داخل همین کلاس دامنه نشسته است — بوی بدی که بعداً درباره‌اش حرف می‌زنیم.
 */
final class Product
{
    public function __construct(
        public string $name,
        public float $price,
        public int $stock,
        public ?int $id = null, // null یعنی هنوز در دیتابیس ثبت نشده
    ) {
    }

    /** اتصال مدل به «دیتابیس» — مثل Eloquent که مدل از کانکشن لاراول استفاده می‌کند */
    private static ?InMemoryDatabase $db = null;

    public static function useDatabase(InMemoryDatabase $db): void
    {
        self::$db = $db;
    }

    /** یافتن یک محصول با شناسه — معادل Product::find($id) در Eloquent */
    public static function find(int $id): ?self
    {
        $row = self::db()->selectById('products', $id);
        return $row === null ? null : self::hydrate($row);
    }

    /** همه‌ی محصولات — معادل Product::all() */
    public static function all(): array
    {
        return array_map(self::hydrate(...), self::db()->select('products'));
    }

    /** فیلتر با شرط ساده — معادل Product::where('stock', '>', 5)->get() */
    public static function where(string $field, string $operator, int|float|string $value): array
    {
        self::db()->log("SELECT * FROM products WHERE {$field} {$operator} {$value}");
        $rows = array_filter(
            self::db()->select('products'),
            static fn (array $r): bool => match ($operator) {
                '>'   => $r[$field] > $value,
                '<'   => $r[$field] < $value,
                '>='  => $r[$field] >= $value,
                '<='  => $r[$field] <= $value,
                '='   => $r[$field] == $value,
                '!='  => $r[$field] != $value,
                default => throw new InvalidArgumentException("عملگر ناشناخته: {$operator}"),
            }
        );
        return array_map(self::hydrate(...), array_values($rows));
    }

    /** ذخیره: اگر شناسه ندارد INSERT، وگرنه UPDATE — معادل $model->save() */
    public function save(): void
    {
        if ($this->id === null) {
            $this->id = self::db()->insert('products', [
                'name'  => $this->name,
                'price' => $this->price,
                'stock' => $this->stock,
            ]);
            return;
        }
        self::db()->update('products', $this->id, [
            'name'  => $this->name,
            'price' => $this->price,
            'stock' => $this->stock,
        ]);
    }

    /** حذف رکورد از دیتابیس */
    public function delete(): void
    {
        if ($this->id !== null) {
            self::db()->delete('products', $this->id);
            $this->id = null;
        }
    }

    /** تبدیل رکورد آرایه‌ای به شیء Product */
    private static function hydrate(array $row): self
    {
        return new self(
            name: $row['name'],
            price: (float) $row['price'],
            stock: (int) $row['stock'],
            id: (int) $row['id'],
        );
    }

    private static function db(): InMemoryDatabase
    {
        return self::$db ?? throw new RuntimeException('ابتدا Product::useDatabase() را صدا بزنید.');
    }
}
