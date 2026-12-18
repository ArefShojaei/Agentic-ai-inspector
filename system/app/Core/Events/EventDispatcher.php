<?php

/**
 * سیستم رویدادها (Event System + Dispatcher + Observer)
 * ---------------------------------------------------------
 * فرآیند حرکت رویداد در این سیستم:
 *
 *   کاری اتفاق می‌افتد (مثلاً «پست لایک شد»)
 *        ↓
 *   Dispatcher رویداد را broadcast می‌کند
 *        ↓
 *   همه‌ی Listenerهای ثبت‌شده برای آن رویداد صدا زده می‌شوند
 *
 * چرا رویداد؟ (نکته‌ی معماری)
 *   ماژول Like نباید بداند «لایک» بعداً چه عواقبی دارد (اعلان، آمار، بَج و ...)
 *   فقط یک رویداد منتشر می‌کند؛ هر ماژولِ دیگر خودش گوش می‌دهد.
 *   نتیجه: اتصال loosened و سیستم قابل توسعه (OCP).
 *
 * الگوی Observer همین است: Subject (رویداد) خبر می‌دهد، Observerها (شنونده‌ها) واکنش نشان می‌دهند.
 */

declare(strict_types=1);

namespace App\Core\Events;

/**
 * قرارداد رویداد: هر رویداد فقط یک نام و یک payload دارد.
 * با readonly، رویداد بعد از ساخت غیرقابل تغییر است (Immutable) — نکته‌ی مهم برای دیباگ.
 */
interface EventInterface
{
    /** نام رویداد؛ مثلاً 'post.liked' */
    public function name(): string;

    /** داده‌های همراه رویداد */
    public function payload(): array;
}

/**
 * پیاده‌سازی عمومی رویداد — برای مواقعی که کلاس اختصاصی نمی‌خواهی.
 * new GenericEvent('post.liked', ['post_id' => 7, 'user_id' => 2])
 */
final class GenericEvent implements EventInterface
{
    public function __construct(
        private readonly string $name,
        private readonly array $payload = [],
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function payload(): array
    {
        return $this->payload;
    }
}

/**
 * منتشرکننده‌ی رویداد (Event Dispatcher)
 *
 * استفاده:
 *   $dispatcher->listen('post.liked', function (EventInterface $e) { ... });
 *   $dispatcher->dispatch(new GenericEvent('post.liked', [...]));
 */
final class EventDispatcher
{
    /** شنونده‌ها بر اساس نام رویداد: event => list of listeners */
    private array $listeners = [];

    /** ثبت شنونده؛ نام رویداد می‌تواند * هم باشد (گوش دادن به همه‌چیز) */
    public function listen(string $eventName, callable $listener): void
    {
        $this->listeners[$eventName][] = $listener;
    }

    /**
     * انتشار رویداد به همه‌ی شنونده‌های منطبق.
     * ترتیب اجرا: ثبت‌شده‌های هم‌نام رویداد، بعد شنونده‌های wildcard (*)
     *
     * @return array نتایج برگشتی از شنونده‌ها (در صورت نیاز به بررسی)
     */
    public function dispatch(EventInterface $event): array
    {
        $results = [];

        foreach ($this->listenersFor($event->name()) as $listener) {
            $results[] = $listener($event);
        }

        return $results;
    }

    /** شنونده‌های یک رویداد (خود + wildcard) */
    private function listenersFor(string $name): array
    {
        return [
            ...($this->listeners[$name] ?? []),
            ...($this->listeners['*'] ?? []),
        ];
    }

    /** حذف همه‌ی شنونده‌های یک رویداد (برای تست) */
    public function forget(string $eventName): void
    {
        unset($this->listeners[$eventName]);
    }

    /** تعداد شنونده‌های ثبت‌شده (برای دیباگ) */
    public function listenerCount(string $eventName): int
    {
        return count($this->listeners[$eventName] ?? []);
    }
}
