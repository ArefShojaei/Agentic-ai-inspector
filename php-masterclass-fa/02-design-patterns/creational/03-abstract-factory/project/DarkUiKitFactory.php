<?php

declare(strict_types=1);

require_once __DIR__ . '/UiKitFactory.php';
require_once __DIR__ . '/DarkButton.php';
require_once __DIR__ . '/DarkAlert.php';
require_once __DIR__ . '/DarkCard.php';

/**
 * کارخانه‌ی مشخص تم تاریک: تمام اعضای خانواده با توکن‌های هماهنگ تیره
 */
final class DarkUiKitFactory implements UiKitFactory
{
    public function createButton(string $label): Button
    {
        return new DarkButton($label);
    }

    public function createAlert(string $message, string $level): Alert
    {
        return new DarkAlert($message, $level);
    }

    public function createCard(string $title, string $body): Card
    {
        return new DarkCard($title, $body);
    }

    public function themeName(): string
    {
        return 'تاریک (Catppuccin Mocha)';
    }
}
