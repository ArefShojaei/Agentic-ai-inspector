<?php

declare(strict_types=1);

namespace Modular\Modules\Inventory;

use Modular\Modules\Inventory\Api\InventoryApi;
use Modular\Shared\Module;
use Modular\Shared\ModuleRegistry;

/**
 * ماژول انبار — صاحب مرز «موجودی».
 * با کاتالوگ هیچ رابطه‌ای ندارد؛ فقط به رویداد سفارش مشترک است.
 */
final class InventoryModule implements Module
{
    public function name(): string
    {
        return 'inventory';
    }

    public function boot(ModuleRegistry $registry): void
    {
        $stocks = new StockRepository();

        // مشترک‌شدن به رویداد بین‌ماژولی؛ Registry خودش می‌داند این اشتراک مالِ ماست
        $handler = new OrderPlacedHandler($stocks);
        $registry->subscribe('orders.order_placed', $handler->handle(...));

        // تنها درگاه رسمی این ماژول برای بقیه
        $registry->expose(InventoryApi::class, new InventoryService($stocks));
    }
}
