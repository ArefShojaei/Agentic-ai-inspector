<?php

declare(strict_types=1);

require_once __DIR__ . '/UiComponent.php';

/**
 * کارت تم تاریک — سایه‌ی ملایم و حاشیه‌ی ظریف روی زمینه‌ی تیره
 */
final class DarkCard implements Card
{
    public function __construct(
        private readonly string $title,
        private readonly string $body,
    ) {
    }

    public function render(): string
    {
        return sprintf(
            '┌─ %s ────────────────%s│ %s%s└────────────────────',
            $this->title,
            PHP_EOL,
            $this->body,
            PHP_EOL,
        );
    }
}
