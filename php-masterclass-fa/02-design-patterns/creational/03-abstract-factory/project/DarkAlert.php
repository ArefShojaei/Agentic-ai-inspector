<?php

declare(strict_types=1);

require_once __DIR__ . '/UiComponent.php';

/**
 * هشدار تم تاریک — سطح (info/success/error) روی آیکون و رنگ مرتب می‌شود
 */
final class DarkAlert implements Alert
{
    private const string LEVEL_BG = 'rgba(137, 220, 235, 0.08)';

    public function __construct(
        private readonly string $message,
        private readonly string $level,
    ) {
    }

    public function render(): string
    {
        $icon = match ($this->level) {
            'success' => '✔',
            'error'   => '✖',
            default   => 'ℹ',
        };

        return sprintf(
            '%s هشدار %s — %s [پس‌زمینه: %s]',
            $icon,
            $this->level,
            $this->message,
            self::LEVEL_BG,
        );
    }
}
