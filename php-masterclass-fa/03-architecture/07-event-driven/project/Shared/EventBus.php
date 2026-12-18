<?php

declare(strict_types=1);

namespace EventDriven\Shared;

/**
 * قرارداد گذرگاه رویداد — ناشر (Publisher) فقط این را می‌شناسد، نه مشترکین را.
 */
interface EventBus
{
    /** ثبت مشترک برای یک نام رویداد */
    public function subscribe(string $eventName, callable $handler): void;

    /** انتشار رویداد به مشترکین */
    public function publish(DomainEvent $event): void;
}
