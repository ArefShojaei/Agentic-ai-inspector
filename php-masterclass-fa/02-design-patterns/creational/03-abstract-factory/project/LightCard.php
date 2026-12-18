<?php

declare(strict_types=1);

require_once __DIR__ . '/UiComponent.php';

/**
 * کارت تم روشن — سایه‌ی نرم روی زمینه‌ی سفید
 */
final class LightCard implements Card
{
    public function __construct(
        private readonly string $title,
        private readonly string $body,
    ) {
    }

    public function render(): string
    {
        return sprintf(
            '╔═ %s ════════════════%s║ %s%s╚══════════════════════',
            $this->title,
            PHP_EOL,
            $this->body,
            PHP_EOL,
        );
    }
}
