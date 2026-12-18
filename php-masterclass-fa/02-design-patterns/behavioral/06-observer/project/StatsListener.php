<?php

declare(strict_types=1);

/** ناظر: به‌روزرسانی آمار فروش */
final class StatsListener
{
    private int $totalOrders = 0;
    private int $totalRevenue = 0;

    public function handle(OrderPlaced $event): void
    {
        $this->totalOrders++;
        $this->totalRevenue += $event->amount;
        echo '  [آمار] فروش تجمعی: ' . $this->totalOrders . ' سفارش / '
            . number_format($this->totalRevenue) . ' تومان', PHP_EOL;
    }

    public function summary(): string
    {
        return "جمع سفارش‌ها: {$this->totalOrders} | درآمد کل: " . number_format($this->totalRevenue) . ' تومان';
    }
}
