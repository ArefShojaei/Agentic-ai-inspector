<?php

declare(strict_types=1);

namespace EventDriven\Domain;

use EventDriven\Shared\DomainEvent;

/**
 * رویداد دامنه‌ای «سفارش ثبت شد» — سند واقعیت؛ غذاى همه‌ی مشترکین.
 */
final class OrderPlaced implements DomainEvent
{
    /**
     * @param list<array{bookId: int, title: string, qty: int, price: int}> $lines
     */
    public function __construct(
        public readonly string $orderId,
        public readonly string $customer,
        public readonly array $lines,
        public readonly int $total,
        public readonly string $occurredOn,
    ) {
    }

    public function eventName(): string
    {
        return 'order.placed';
    }

    public function occurredOn(): string
    {
        return $this->occurredOn;
    }

    public function toPayload(): array
    {
        // فقط داده‌ی مورد نیازِ بیرونِ مرز — نه شیء Order کامل
        return [
            'order_id' => $this->orderId,
            'customer' => $this->customer,
            'total' => $this->total,
            'items' => array_map(
                static fn (array $line): array => ['title' => $line['title'], 'qty' => $line['qty']],
                $this->lines,
            ),
        ];
    }
}
