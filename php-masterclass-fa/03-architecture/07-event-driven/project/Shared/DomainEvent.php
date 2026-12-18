<?php

declare(strict_types=1);

namespace EventDriven\Shared;

/**
 * قرارداد رویداد دامنه‌ای (Domain Event).
 * رویداد = واقعیتی که «در گذشته رخ داده»؛ اسمش ماضی است و قابل تغییر نیست.
 */
interface DomainEvent
{
    /** نام منطقی رویداد — کلید اشتراک مشترکین، مثل order.placed */
    public function eventName(): string;

    /** زمان وقوع (ISO) */
    public function occurredOn(): string;

    /** داده‌ی خام برای انتقال به بیرون از مرز (رویداد انتگرال) */
    public function toPayload(): array;
}
