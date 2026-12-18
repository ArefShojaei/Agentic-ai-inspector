<?php

declare(strict_types=1);

namespace EventDriven\Shared;

/**
 * باس همگام (sync): همان لحظه‌ی publish همه‌ی مشترکین، به ترتیب ثبت، اجرا می‌شوند.
 * ساده و ترتیب‌دار؛ ولی خطای هر مشترک مستقیم به فراخوان منتقل می‌شود
 * و مشترکین بعدی را هم از اجرا می‌اندازد.
 */
final class SyncEventBus implements EventBus
{
    /** @var array<string, list<callable>> */
    private array $subscribers = [];

    public function subscribe(string $eventName, callable $handler): void
    {
        $this->subscribers[$eventName][] = $handler;
    }

    public function publish(DomainEvent $event): void
    {
        foreach ($this->subscribers[$event->eventName()] ?? [] as $handler) {
            // بدون try/catch: خطا همان لحظه بالا می‌رود — دردسرِ sync
            $handler($event);
        }
    }
}
