<?php

/**
 * ابزارهای متنی (String Helpers)
 * ----------------------------------
 * کارهای رایج روی رشته‌ها که همه‌جا لازم می‌شوند؛
 * مخصوصاً برای ساخت Slug آدرس‌های فارسی/انگلیسی SEO-friendly.
 */

declare(strict_types=1);

namespace App\Utils;

final class Str
{
    /** حرف اول بزرگ (برای نام‌ها) */
    public static function ucfirst(string $value): string
    {
        return mb_strtoupper(mb_substr($value, 0, 1)) . mb_substr($value, 1);
    }

    /**
     * ساخت Slug آدرس‌ی خوانا (SEO Friendly URL)
     * "10 PHP نکته مهم!" → "10-php-نکته-مهم"
     *
     * نکته: حروف فارسی در URL مجازند و برای سئوی فارسی حتی بهترند.
     */
    public static function slug(string $title, string $separator = '-'): string
    {
        $title = mb_strtolower(trim($title));

        // جایگزینی فاصله‌ها و علائم با جداکننده
        $title = preg_replace('/[^\p{L}\p{Nd}]+/u', $separator, $title) ?? '';
        $title = trim($title, $separator);

        // حذف جداکننده‌های تکراری
        return preg_replace('/' . preg_quote($separator, '/') . '{2,}/', $separator, $title) ?? '';
    }

    /** کوتاه‌کردن متن با سه‌نقطه (برای excerpt مقاله) */
    public static function limit(string $value, int $limit = 100, string $end = '…'): string
    {
        if (mb_strlen($value) <= $limit) {
            return $value;
        }
        return rtrim(mb_substr($value, 0, $limit)) . $end;
    }

    /** نام تصادفی (برای اسم فایل آپلودی) */
    public static function random(int $length = 16): string
    {
        return substr(bin2hex(random_bytes((int) ceil($length / 2))), 0, $length);
    }

    /** بررسی شروع/پایان رشته با fallback — چون str_starts_with در PHP8 هست، فقط wrapper */
    public static function startsWith(string $haystack, string $needle): bool
    {
        return str_starts_with($haystack, $needle);
    }

    /** تبدیل kebab-case به CamelCase (مخصوص نام ستون‌ها) */
    public static function camel(string $value): string
    {
        $parts = preg_split('/[-_\s]+/', $value) ?: [];
        $camel = '';
        foreach ($parts as $i => $part) {
            $camel .= $i === 0 ? $part : self::ucfirst($part);
        }
        return $camel;
    }
}
