<?php

declare(strict_types=1);

namespace Modular\Modules\Inventory;

use Modular\Modules\Orders\Api\OrderPlaced;

/**
 * مشترک داخلی انبار به رویداد «سفارش ثبت شد».
 * این کلاس تنها نقطه‌ی تماس ماژول Inventory با ماژول Orders است
 * و فقط با قرارداد عمومی (OrderPlaced در Api) کار می‌کند.
 */
final class OrderPlacedHandler
{
    private const LOW_STOCK_THRESHOLD = 3;

    public function __construct(private readonly StockRepository $stocks)
    {
    }

    public function handle(OrderPlaced $event): void
    {
        $warnings = [];
        foreach ($event->lines as $line) {
            $this->stocks->decrement($line['bookId'], $line['qty']);
            $remaining = $this->stocks->stockOf($line['bookId']);
            if ($remaining <= self::LOW_STOCK_THRESHOLD) {
                $warnings[] = "{$line['title']} → باقی‌مانده: {$remaining}";
            }
        }
        echo "📦 [انبار] موجودی برای {$event->orderId} به‌روز شد" . PHP_EOL;
        foreach ($warnings as $warning) {
            echo "   ⚠️ موجودی کم: {$warning}" . PHP_EOL;
        }
    }
}
