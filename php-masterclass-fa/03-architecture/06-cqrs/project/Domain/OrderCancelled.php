<?php

declare(strict_types=1);

namespace Cqrs\Domain;

use Cqrs\Shared\Event;

/**
 * رویداد «سفارش لغو شد» — واقعیت دوم؛ پروجکشن‌ها خودشان جمعش می‌زنند.
 */
final class OrderCancelled implements Event
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $reason,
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
        return 'سفارش لغو شد';
    }
}
