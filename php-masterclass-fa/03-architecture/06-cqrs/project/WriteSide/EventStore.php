<?php

declare(strict_types=1);

namespace Cqrs\WriteSide;

use Cqrs\Domain\OrderPlaced;
use Cqrs\Shared\EventBus;

/**
 * مخزن رویدادها (Event Store) — ساده: آرایه‌ای از رویدادها به ترتیب وقوع.
 * منبع حقیقتِ سیستم؛ هر پروجکشن از همین رویدادها ساخته می‌شود.
 */
final class EventStore
{
    /** @var list<object> */
    private array $events = [];

    public function append(object $event): void
    {
        $this->events[] = $event;
    }

    /** @return list<object> */
    public function all(): array
    {
        return $this->events;
    }

    /** @return list<object> رویدادهای یک aggregate مشخص */
    public function eventsFor(string $aggregateId): array
    {
        $found = [];
        foreach ($this->events as $event) {
            if (method_exists($event, 'aggregateId') && $event->aggregateId() === $aggregateId) {
                $found[] = $event;
            }
        }

        return $found;
    }

    /** بازپخش کل تاریخ به مشترکین — قلب قابلیت rebuild پروجکشن‌ها */
    public function replayTo(EventBus $bus): void
    {
        foreach ($this->events as $event) {
            $bus->dispatch($event);
        }
    }
}
