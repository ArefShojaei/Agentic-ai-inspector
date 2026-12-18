<?php

declare(strict_types=1);

/**
 * کدک‌های پشتیبانی‌شده — قلب کوچکِ زیرسیستم
 * هر فرمت ورودی/خروجی یک کدک مشخص دارد.
 */
enum Codec: string
{
    case Ogg = 'ogg';
    case Mp4 = 'mp4';
    case Webm = 'webm';

    /** برچسب فارسی برای لاگ‌ها */
    public function label(): string
    {
        return match ($this) {
            self::Ogg => 'Ogg Theora (رایگان و سبک)',
            self::Mp4 => 'MPEG-4 / H.264 (سازگار با همه‌جا)',
            self::Webm => 'WebM / VP9 (مخصوص وب)',
        };
    }

    /** فرمت فایل → کدک؛ فرمت ناشناخته همان‌جا رد می‌شود */
    public static function fromExtension(string $extension): self
    {
        return match (strtolower($extension)) {
            'ogg' => self::Ogg,
            'mp4' => self::Mp4,
            'webm' => self::Webm,
            default => throw new InvalidArgumentException(
                "فرمت «{$extension}» توسط این زیرسیستم پشتیبانی نمی‌شود",
            ),
        };
    }
}
