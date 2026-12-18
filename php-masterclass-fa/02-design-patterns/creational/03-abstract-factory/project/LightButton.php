<?php

declare(strict_types=1);

require_once __DIR__ . '/UiComponent.php';

/**
 * دکمه‌ی تم روشن — توکن‌های رنگ تم روشن
 */
final class LightButton implements Button
{
    public function __construct(private readonly string $label)
    {
    }

    public function render(): string
    {
        return sprintf(
            'دکمه «%s» [پس‌زمینه: %s، متن: %s، گوشه: ۴ پیکسل]',
            $this->label,
            '#2563EB',   // آبی پررنگ
            '#FFFFFF',   // متن سفید
        );
    }
}
