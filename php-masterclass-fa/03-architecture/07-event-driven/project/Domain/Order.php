<?php

declare(strict_types=1);

namespace EventDriven\Domain;

/**
 * Aggregate سفارش — هنگام place شدن، رویدادش را «ضبط» می‌کند؛
 * خودش چیزی منتشر نمی‌کند (انتشار کار سرویس است، نه دامنه).
 */
final class Order
{
    /** @var list<OrderPlaced> */
    private array $recordedEvents = [];

    /**
     * @param list<array{bookId: int, title: string, qty: int, price: int}> $lines
     */
    private function __construct(
        public readonly string $orderId,
        public readonly string $customer,
        public readonly array $lines,
        public readonly int $total,
    ) {
    }

    /**
     * @param list<array{bookId: int, title: string, qty: int, price: int}> $lines
     */
    public static function place(string $orderId, string $customer, array $lines, int $total): self
    {
        $order = new self($orderId, $customer, $lines, $total);
        $order->record(new OrderPlaced(
            orderId: $orderId,
            customer: $customer,
            lines: $lines,
            total: $total,
            occurredOn: date('Y-m-d H:i:s'),
        ));

        return $order;
    }

    private function record(OrderPlaced $event): void
    {
        $this->recordedEvents[] = $event;
    }

    /** رویدادهای ضبط‌شده را تحویل بده و بافر را خالی کن */
    public function releaseEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];

        return $events;
    }
}
