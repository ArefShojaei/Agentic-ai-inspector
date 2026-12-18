<?php

declare(strict_types=1);

namespace EventDriven\Subscribers;

use EventDriven\Domain\OrderPlaced;

/**
 * مشترک آمار — فروش روزانه را جمع می‌زند؛ مدل خواندنیِ خودش را دارد.
 */
final class StatsSubscriber
{
    private int $orderCount = 0;

    private int $revenue = 0;

    public function onOrderPlaced(OrderPlaced $event): void
    {
        $this->orderCount++;
        $this->revenue += $event->total;
        echo "📈 [آمار] فروش جدید ثبت شد — مجموع تا این‌جا: {$this->orderCount} سفارش، "
            . number_format($this->revenue) . ' تومان' . PHP_EOL;
    }

    public function report(): string
    {
        return "{$this->orderCount} سفارش، درآمد " . number_format($this->revenue) . ' تومان';
    }
}
