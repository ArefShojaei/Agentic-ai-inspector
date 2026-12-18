<?php

declare(strict_types=1);

namespace Cqrs\WriteSide;

use Cqrs\Domain\OrderCancelled;
use Cqrs\Shared\EventBus;

/**
 * هندلر نوشتنِ «لغو سفارش» — تصمیم لغو از تاریخِ رویدادها گرفته می‌شود.
 */
final class CancelOrderHandler
{
    public function __construct(
        private readonly EventStore $store,
        private readonly EventBus $bus,
    ) {
    }

    public function handle(CancelOrderCommand $command): void
    {
        $history = $this->store->eventsFor($command->orderId);
        $placed = null;
        foreach ($history as $event) {
            if ($event instanceof \Cqrs\Domain\OrderPlaced) {
                $placed = $event;
            }
            if ($event instanceof OrderCancelled) {
                throw new \RuntimeException("سفارش {$command->orderId} قبلا لغو شده است.");
            }
        }
        if ($placed === null) {
            throw new \RuntimeException("سفارش {$command->orderId} یافت نشد.");
        }

        $event = new OrderCancelled(
            orderId: $command->orderId,
            reason: $command->reason,
            occurredOn: date('Y-m-d H:i:s'),
        );
        $this->store->append($event);
        $this->bus->dispatch($event);
    }
}
