<?php

declare(strict_types=1);

namespace EventDriven\Shared;

/**
 * باس ناهمگام — شبیه‌سازی صف پیام (RabbitMQ/Kafka) درون یک پروسه:
 * publish فقط رویداد را در صف می‌نشاند؛ مشترکین هنگام flush (کارگر/worker) اجرا می‌شوند.
 * خطای هر مشترک، بقیه را نمی‌کشد: به «صف خطا» (dead-letter) می‌رود و retry می‌خورد.
 */
final class QueuedEventBus implements EventBus
{
    /** @var array<string, list<callable>> */
    private array $subscribers = [];

    /** @var list<DomainEvent> */
    private array $queue = [];

    /** @var list<array{event: DomainEvent, handler: callable, error: string}> */
    private array $deadLetters = [];

    public function subscribe(string $eventName, callable $handler): void
    {
        $this->subscribers[$eventName][] = $handler;
    }

    public function publish(DomainEvent $event): void
    {
        $this->queue[] = $event; // هنوز هیچ مشترکی خبر ندارد
    }

    public function pendingCount(): int
    {
        return count($this->queue);
    }

    public function deadLetterCount(): int
    {
        return count($this->deadLetters);
    }

    /** تخلیه‌ی صف مثل مصرف پیام توسط worker — هر مشترک در try/catch خودش */
    public function flush(): void
    {
        foreach ($this->queue as $event) {
            foreach ($this->subscribers[$event->eventName()] ?? [] as $handler) {
                try {
                    $handler($event);
                } catch (\Throwable $e) {
                    // فقط همین مشترکِ همین پیام خراب شد؛ نه بقیه و نه پیام‌های بعدی
                    $this->deadLetters[] = ['event' => $event, 'handler' => $handler, 'error' => $e->getMessage()];
                }
            }
        }
        $this->queue = [];
    }

    /** تلاش دوباره فقط برای مشترک‌های خراب — مشترک سالم دوباره اجرا نمی‌شود */
    public function retryDeadLetters(): int
    {
        $count = count($this->deadLetters);
        foreach ($this->deadLetters as $letter) {
            try {
                ($letter['handler'])($letter['event']);
            } catch (\Throwable $e) {
                // باز هم خراب بود؛ در صف خطا می‌ماند (مثل retry با backoff)
                $this->deadLetters[] = ['event' => $letter['event'], 'handler' => $letter['handler'], 'error' => $e->getMessage()];
            }
        }
        $this->deadLetters = [];

        return $count;
    }
}
