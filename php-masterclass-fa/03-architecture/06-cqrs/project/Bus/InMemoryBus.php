<?php

declare(strict_types=1);

namespace Cqrs\Bus;

use Cqrs\Shared\EventBus;

/**
 * باس همگامِ درون‌حافظه‌ای: همان لحظه‌ی dispatch، مشترکین صدا زده می‌شوند.
 * مناسب مونولیت؛ معادل مفهومی sync event یا Broadcast داخل یک پروسه.
 */
final class InMemoryBus implements EventBus
{
    /** @var array<string, list<callable>> */
    private array $subscribers = [];

    public function subscribe(string $eventClass, callable $handler): void
    {
        $this->subscribers[$eventClass][] = $handler;
    }

    public function dispatch(object $event): void
    {
        foreach ($this->subscribers[$event::class] ?? [] as $handler) {
            $handler($event);
        }
    }
}
