<?php

declare(strict_types=1);

/**
 * Observable مینیمال — شبیه‌سازی «دیتابایندینگ» در PHP.
 * در Vue/WPF فریم‌ورک خودش تغییرات state را رصد می‌کند؛
 * در PHP چنین مکانیزمی در زبان نیست، پس این کلاس را دستی ساختیم:
 * مشترک‌ها (Views) ثبت می‌شوند و هر تغییر state همه را خبردار می‌کند.
 */
class Observable
{
    /** @var array<string, list<callable>> */
    private array $listeners = [];

    /** ثبت مشترک برای یک رویداد مشخص */
    public function subscribe(string $event, callable $listener): void
    {
        $this->listeners[$event][] = $listener;
    }

    /** خبردار کردن همه‌ی مشترک‌های یک رویداد */
    protected function notify(string $event, mixed $payload = null): void
    {
        foreach ($this->listeners[$event] ?? [] as $listener) {
            $listener($payload);
        }
    }
}
