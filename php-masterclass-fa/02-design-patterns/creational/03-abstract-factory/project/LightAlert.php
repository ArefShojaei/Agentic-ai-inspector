<?php

declare(strict_types=1);

require_once __DIR__ . '/UiComponent.php';

/**
 * هشدار تم روشن — پس‌زمینه‌ی رنگی با متن تیره (الگوی رایج بوت‌استرپ)
 */
final class LightAlert implements Alert
{
    public function __construct(
        private readonly string $message,
        private readonly string $level,
    ) {
    }

    public function render(): string
    {
        $style = match ($this->level) {
            'success' => 'پس‌زمینه‌ی سبز روشن با متن سبز تیره',
            'error'   => 'پس‌زمینه‌ی قرمز روشن با متن قرمز تیره',
            default   => 'پس‌زمینه‌ی آبی روشن با متن آبی تیره',
        };

        return sprintf('هشدار %s — %s [%s]', $this->level, $this->message, $style);
    }
}
