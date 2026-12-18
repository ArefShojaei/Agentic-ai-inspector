<?php

declare(strict_types=1);

namespace EventDriven\Subscribers;

use EventDriven\Domain\Catalog;
use EventDriven\Domain\OrderPlaced;

/**
 * مشترک انبار — با هر سفارش، موجودی را کم می‌کند و در صورت کم‌شدن هشدار می‌دهد.
 */
final class InventorySubscriber
{
    private const LOW_STOCK_THRESHOLD = 3;

    public function __construct(private readonly Catalog $catalog)
    {
    }

    public function onOrderPlaced(OrderPlaced $event): void
    {
        $titles = [];
        foreach ($event->lines as $line) {
            $book = $this->catalog->find($line['bookId']);
            $book?->decrement($line['qty']);
            if ($book !== null && $book->stock() <= self::LOW_STOCK_THRESHOLD) {
                $titles[] = "{$book->title} (باقی‌مانده: {$book->stock()})";
            }
        }
        echo "📦 [انبار] موجودی برای {$event->orderId} به‌روز شد" . PHP_EOL;
        foreach ($titles as $title) {
            echo "   ⚠️ موجودی کم: {$title}" . PHP_EOL;
        }
    }
}
