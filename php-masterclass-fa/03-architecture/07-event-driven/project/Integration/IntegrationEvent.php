<?php

declare(strict_types=1);

namespace EventDriven\Integration;

use EventDriven\Shared\DomainEvent;

/**
 * رویداد انتگرال — پاکتِ JSONی که از مرز سرویس رد می‌شود.
 * برخلاف رویداد دامنه‌ای: نسخه‌دار است، قراردادش عمومی است و دوباره منتشر می‌شود.
 */
final class IntegrationEvent
{
    public function __construct(
        public readonly string $eventId,
        public readonly string $type,
        public readonly int $version,
        public readonly array $payload,
        public readonly string $publishedAt,
    ) {
    }

    public function toJson(): string
    {
        return json_encode(
            [
                'event_id' => $this->eventId,
                'type' => $this->type,
                'version' => $this->version,
                'payload' => $this->payload,
                'published_at' => $this->publishedAt,
            ],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        ) ?: '{}';
    }
}
