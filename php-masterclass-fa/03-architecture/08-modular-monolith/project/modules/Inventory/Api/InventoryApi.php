<?php

declare(strict_types=1);

namespace Modular\Modules\Inventory\Api;

/**
 * قرارداد عمومی ماژول Inventory — موجودیِ انبار.
 */
interface InventoryApi
{
    public function stockOf(int $bookId): int;

    /** @return array<int, int> شناسه کتاب => موجودی باقی‌مانده */
    public function allStocks(): array;
}
