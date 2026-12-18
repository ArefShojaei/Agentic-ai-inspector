<?php

declare(strict_types=1);

require_once __DIR__ . '/UiKitFactory.php';
require_once __DIR__ . '/LightButton.php';
require_once __DIR__ . '/LightAlert.php';
require_once __DIR__ . '/LightCard.php';

/**
 * کارخانه‌ی مشخص تم روشن: تمام اعضای خانواده با توکن‌های هماهنگ روشن
 */
final class LightUiKitFactory implements UiKitFactory
{
    public function createButton(string $label): Button
    {
        return new LightButton($label);
    }

    public function createAlert(string $message, string $level): Alert
    {
        return new LightAlert($message, $level);
    }

    public function createCard(string $title, string $body): Card
    {
        return new LightCard($title, $body);
    }

    public function themeName(): string
    {
        return 'روشن (Bootstrap Blue)';
    }
}
