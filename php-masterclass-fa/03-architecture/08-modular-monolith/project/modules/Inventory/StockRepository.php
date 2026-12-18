<?php

declare(strict_types=1);

namespace Modular\Modules\Inventory;

/**
 * مخزن داخلی موجودی — دیتابیس خصوصی ماژول Inventory.
 * دقت کنید: موجودی «کتاب» این‌جاست نه در ماژول Catalog؛
 * هر داده‌ای متعلق به ماژولی است که قواعدش را می‌نویسد.
 */
final class StockRepository
{
    /** @var array<int, int> */
    private array $stocks;

    public function __construct()
    {
        $this->stocks = [1 => 10, 2 => 4, 3 => 8];
    }

    public function stockOf(int $bookId): int
    {
        return $this->stocks[$bookId] ?? 0;
    }

    /** @return array<int, int> */
    public function all(): array
    {
        return $this->stocks;
    }

    public function decrement(int $bookId, int $quantity): void
    {
        $this->stocks[$bookId] = ($this->stocks[$bookId] ?? 0) - $quantity;
    }
}
