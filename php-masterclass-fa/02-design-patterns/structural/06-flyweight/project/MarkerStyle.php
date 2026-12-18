<?php

declare(strict_types=1);

/**
 * وزن‌سبک (Flyweight): حالتِ مشترکِ یک «نوع مارکر» — آیکون، رنگ، برچسب
 * و داده‌ی رندرشده‌ی آیکون (اسپرایت) که بین همه‌ی مارکرهای هم‌نوع تقسیم می‌شود.
 */
final class MarkerStyle
{
    /** شبیه‌سازی داده‌ی رندرشده‌ی آیکون (مثلاً بیت‌مپ ۳۸۴ بایتی که از دیسک آمده) */
    public readonly string $sprite;

    private function __construct(
        public readonly string $icon,
        public readonly string $color,
        public readonly string $label,
    ) {
        $this->sprite = str_repeat('█', 128); // ۱۲۸ کاراکتر × ۳ بایت = ۳۸۴ بایت
    }

    /** هر نوع مارکرِ پشتیبانی‌شده — نمونه‌ی تازه می‌سازد (برای حالتِ بدونِ اشتراک) */
    public static function for(string $type): self
    {
        [$icon, $color, $label] = match ($type) {
            'tree' => ['🌳', 'سبز', 'درخت'],
            'building' => ['🏢', 'نارنجی', 'ساختمان'],
            'car' => ['🚗', 'آبی', 'خودرو'],
            'bench' => ['🪑', 'قهوه‌ای', 'نیمکت'],
            default => throw new InvalidArgumentException("نوع مارکر «{$type}» شناخته نشد"),
        };

        return new self($icon, $color, $label);
    }
}
