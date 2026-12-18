<?php

declare(strict_types=1);

namespace Modular\Modules\Inventory;

use Modular\Modules\Inventory\Api\InventoryApi;

/**
 * پیاده‌سازی داخلی قرارداد InventoryApi.
 */
final class InventoryService implements InventoryApi
{
    public function __construct(private readonly StockRepository $stocks)
    {
    }

    public function stockOf(int $bookId): int
    {
        return $this->stocks->stockOf($bookId);
    }

    public function allStocks(): array
    {
        return $this->stocks->all();
    }
}
