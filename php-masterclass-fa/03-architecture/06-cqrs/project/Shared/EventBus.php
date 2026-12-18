<?php

declare(strict_types=1);

namespace Cqrs\Shared;

/**
 * قرارداد گذرگاه رویداد — نقطه‌ی اتصال Write side به Read side.
 */
interface EventBus
{
    /** ثبت مشترک برای یک نوع رویداد */
    public function subscribe(string $eventClass, callable $handler): void;

    /** انتشار رویداد به مشترکین */
    public function dispatch(object $event): void;
}
