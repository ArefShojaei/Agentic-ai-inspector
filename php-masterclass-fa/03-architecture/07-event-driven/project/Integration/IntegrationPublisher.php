<?php

declare(strict_types=1);

namespace EventDriven\Integration;

use EventDriven\Shared\DomainEvent;

/**
 * ناشر انتگرال — رویداد دامنه‌ای را به رویداد انتگرال «ترجمه» و منتشر می‌کند.
 * در دنیای واقعی این‌جا producer مربوط به RabbitMQ/Kafka می‌نشیند
 * و پیام به exchange/broker برای سرویس‌های دیگر می‌رود.
 */
final class IntegrationPublisher
{
    public function publish(DomainEvent $event): IntegrationEvent
    {
        $envelope = new IntegrationEvent(
            eventId: bin2hex(random_bytes(4)),
            type: $event->eventName(),
            version: 1,
            payload: $event->toPayload(),
            publishedAt: date('Y-m-d\TH:i:sP'),
        );

        // (شبیه‌سازی) $producer->publish('analytics.exchange', $envelope->toJson());
        return $envelope;
    }
}
