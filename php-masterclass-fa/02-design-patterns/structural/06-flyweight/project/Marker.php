<?php

declare(strict_types=1);

require_once __DIR__ . '/MarkerStyle.php';

/**
 * مارکر روی نقشه‌ی شهر — فقط حالتِ یکتا را نگه می‌دارد: مختصات.
 * آیکون و رنگ و اسپرایت در شیءِ مشترکِ MarkerStyle زندگی می‌کنند.
 */
final class Marker
{
    public function __construct(
        public readonly int $x,
        public readonly int $y,
        public readonly MarkerStyle $style,
    ) {
    }

    /** توصیف برای لاگ/پیش‌نمایش: ترکیب حالتِ یکتا و مشترک */
    public function describe(): string
    {
        return sprintf(
            '%s %s %s در مختصات (%d، %d)',
            $this->style->icon,
            $this->style->label,
            $this->style->color,
            $this->x,
            $this->y,
        );
    }
}
