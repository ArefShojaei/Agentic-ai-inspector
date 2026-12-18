<?php

declare(strict_types=1);

/**
 * پخش‌کننده‌ی رویداد (Event Dispatcher) — قلب الگوی Observer.
 * ناظرها را به تفکیک «نوع رویداد» نگه می‌دارد و هنگام انتشار، همه را صدا می‌زند.
 */
final class EventDispatcher
{
    /** @var array<class-string, object[]> لیست ناظران هر رویداد */
    private array $listeners = [];

    /** @var array<class-string, callable[]> لیست کال‌بک‌های هر رویداد */
    private array $callbacks = [];

    /** ثبت ناظر کلاسی (یک متد handle روی شیء) */
    public function listen(object $listener, string $eventType): void
    {
        $this->listeners[$eventType][] = $listener;
    }

    /** ثبت ناظر تابعی — با first-class callable syntax */
    public function on(string $eventType, callable $callback): void
    {
        $this->callbacks[$eventType][] = $callback;
    }

    /** انتشار رویداد به همه‌ی ناظرانِ آن نوع */
    public function dispatch(object $event): void
    {
        $type = $event::class;

        foreach ($this->listeners[$type] ?? [] as $listener) {
            // فراخوانی متد handle — همان کاری که لاراول با Listener می‌کند
            $listener->handle($event);
        }

        foreach ($this->callbacks[$type] ?? [] as $callback) {
            $callback($event);
        }
    }

    /** حذف همه‌ی ناظران یک رویداد (مثلاً در تست‌ها) */
    public function forget(string $eventType): void
    {
        unset($this->listeners[$eventType], $this->callbacks[$eventType]);
    }

    public function countListeners(string $eventType): int
    {
        return count($this->listeners[$eventType] ?? []) + count($this->callbacks[$eventType] ?? []);
    }
}
