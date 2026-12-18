<?php

declare(strict_types=1);

/** دیسپچر رویدادهای دامنه (پیاده‌سازی ساده‌ی Observer) */
final class EventBus
{
    /** @var array<string, list<callable>> شنونده‌ها به تفکیک نام رویداد */
    private array $listeners = [];

    public function on(string $event, callable $listener): void
    {
        $this->listeners[$event][] = $listener;
    }

    public function dispatch(string $event, object $payload): void
    {
        foreach ($this->listeners[$event] ?? [] as $listener) {
            $listener($payload);
        }
    }
}
