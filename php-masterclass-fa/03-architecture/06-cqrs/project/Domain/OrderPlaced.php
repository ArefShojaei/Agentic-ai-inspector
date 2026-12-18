<?php

declare(strict_types=1);

namespace Cqrs\Domain;

use Cqrs\Shared\Event;

/**
 * رویداد «سفارش ثبت شد» — سند واقعیت؛ منبع تغذیه‌ی هر دو سمت.
 */
final class OrderPlaced implements Event
{
    /**
     * @param list<array{title: string, qty: int, price: int}> $lines
     */
    public function __construct(
        public readonly string $orderId,
        public readonly string $customer,
        public readonly array $lines,
        public readonly int $total,
        public readonly string $occurredOn,
    ) {
    }

    public function aggregateId(): string
    {
        return $this->orderId;
    }

    public function occurredOn(): string
    {
        return $this->occurredOn;
    }

    public function label(): string
    {
        return 'سفارش ثبت شد';
    }
}
