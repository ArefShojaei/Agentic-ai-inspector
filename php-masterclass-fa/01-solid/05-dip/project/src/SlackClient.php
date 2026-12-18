<?php

declare(strict_types=1);

/** کلاینت Slack (شبیه‌سازی) — جزئیات سطح‌پایین */
final class SlackClient
{
    public function __construct(public readonly string $webhook = 'https://hooks.example/T000/B000/xxxx')
    {
    }

    public function post(string $channel, string $text): bool
    {
        // در پروژه‌ی واقعی: POST به وب‌هوکِ اسلک
        return str_starts_with($channel, '#');
    }
}
