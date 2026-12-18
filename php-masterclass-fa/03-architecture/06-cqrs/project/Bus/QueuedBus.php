<?php

declare(strict_types=1);

namespace Cqrs\Bus;

use Cqrs\Shared\EventBus;

/**
 * باسِ صف‌شده — شبیه‌سازی انتقال رویداد به پروجکشن از راه صف (RabbitMQ و دوستان):
 * رویداد در صف می‌نشیند و تا flush نشود به هیچ مشترکی نمی‌رسد؛
 * این تأخیر همان «consistency نهایی» است که در README درباره‌اش حرف می‌زنیم.
 */
final class QueuedBus implements EventBus
{
    /** @var array<string, list<callable>> */
    private array $subscribers = [];

    /** @var list<object> */
    private array $queue = [];

    public function subscribe(string $eventClass, callable $handler): void
    {
        $this->subscribers[$eventClass][] = $handler;
    }

    public function dispatch(object $event): void
    {
        $this->queue[] = $event; // فقط در صف می‌نشیند؛ هنوز هیچ‌کس نمی‌داند
    }

    /** آیا رویدادِ فراموش‌شده‌ای در صف مانده؟ */
    public function pendingCount(): int
    {
        return count($this->queue);
    }

    /** تخلیه‌ی صف — مثل مصرف پیام‌ها توسط worker */
    public function flush(): void
    {
        foreach ($this->queue as $event) {
            foreach ($this->subscribers[$event::class] ?? [] as $handler) {
                $handler($event);
            }
        }
        $this->queue = [];
    }
}
