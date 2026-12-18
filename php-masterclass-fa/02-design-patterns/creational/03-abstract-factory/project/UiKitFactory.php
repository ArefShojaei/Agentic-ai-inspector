<?php

declare(strict_types=1);

require_once __DIR__ . '/UiComponent.php';

/**
 * کیت رابط کاربری (UI Kit) — کارخانه‌ی انتزاعی.
 * قرارداد: هر پیاده‌سازی باید «کل خانواده» را با ظاهرِ هماهنگ بسازد.
 */
interface UiKitFactory
{
    public function createButton(string $label): Button;

    public function createAlert(string $message, string $level): Alert;

    public function createCard(string $title, string $body): Card;

    /** نام تم — فقط برای گزارش */
    public function themeName(): string;
}
