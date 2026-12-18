<?php

/**
 * پاک‌سازی ورودی (Sanitizer / XSS Protection)
 * -----------------------------------------------
 * اعتبارسنجی (Validator) می‌گوید داده «معتبر» است یا نه؛
 * پاک‌سازی می‌گوید داده را «امن/تمیز» برای مقصد خاص کن:
 *
 *   - خروجی HTML → htmlspecialchars (ضد XSS)
 *   - ذخیره در دیتابیس → prepared statements (که QueryBuilder انجام می‌دهد)
 *   - حذف کاراکترهای کنترلی، نرمال‌سازی تلفن، حذف تگ‌ها
 *
 * نکته‌ی طلایی امنیت:
 *   «Encode at Output» — پاک‌سازی XSS جایی انجام می‌شود که داده به
 *   HTML می‌رود، نه لزوماً موقع ورود. (ولی هر دو لایه خوب است.)
 */

declare(strict_types=1);

namespace App\Utils;

final class Sanitizer
{
    /**
     * امن‌سازی برای نمایش در HTML (ضد XSS)
     * <script>alert('xss')</script> → &lt;script&gt;...
     */
    public static function escapeHtml(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** حذف کامل تگ‌های HTML (وقتی متن خالص می‌خواهی، مثل نام کاربر) */
    public static function stripTags(mixed $value): string
    {
        return strip_tags((string) $value);
    }

    /** حذف فاصله‌های اضافه از دو طرف و داخل متن‌های تک‌خطی */
    public static function trim(mixed $value): string
    {
        return trim((string) $value);
    }

    /** حذف کاراکترهای نامرئی و کنترلی (مخفی در متن — حمله‌ی رایج) */
    public static function removeInvisible(string $value): string
    {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    }

    /** نرمال‌سازی شماره موبایل ایران به فرمت 09xxxxxxxxx */
    public static function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[^\d+]/', '', $phone) ?? '';
        $phone = str_starts_with($phone, '+98') ? '0' . substr($phone, 3) : $phone;
        $phone = str_starts_with($phone, '0098') ? '0' . substr($phone, 4) : $phone;
        $phone = str_starts_with($phone, '9') && strlen($phone) === 10 ? '0' . $phone : $phone;
        return $phone;
    }

    /** نرمال‌سازی ایمیل (حروف کوچک + trim) */
    public static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    /** پاک‌سازی کامل یک ورودی متنی: فاصله + تگ + کاراکترهای کنترلی */
    public static function cleanText(string $value): string
    {
        return self::removeInvisible(self::stripTags(self::trim($value)));
    }
}
