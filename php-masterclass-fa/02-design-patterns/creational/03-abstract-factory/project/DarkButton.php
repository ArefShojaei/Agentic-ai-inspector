<?php

declare(strict_types=1);

require_once __DIR__ . '/UiComponent.php';

/**
 * دکمه‌ی تم تاریک — توکن‌های رنگ این تم درون کلاس قایم است
 */
final class DarkButton implements Button
{
    public function __construct(private readonly string $label)
    {
    }

    public function render(): string
    {
        return sprintf(
            'دکمه «%s» [پس‌زمینه: %s، متن: %s، گوشه: گرد]',
            $this->label,
            '#1E1E2E',   // بنفشِ خیلی تیره
            '#CDD6F4',   // متن روشن
        );
    }
}
