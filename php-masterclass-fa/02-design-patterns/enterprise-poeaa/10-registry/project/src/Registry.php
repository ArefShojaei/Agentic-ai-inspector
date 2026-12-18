<?php

declare(strict_types=1);

/**
 * Registry — انبار سراسری اشیاء با کلید (namespace + key).
 * اشیاء پرمصرفِ تک‌نمونه (Config، Logger، Db) فقط در bootstrap این‌جا ثبت می‌شوند
 * و بقیه‌ی کلاس‌ها بدون پاس‌دادن از سازنده، با همان کلید برمی‌دارند.
 */
final class Registry
{
    /** نگه‌دارنده‌ی اشیاء: namespace سپس کلید سپس خودِ شیء */
    private static array $store = [];

    /** درج شیء — کلید تکراری مجاز نیست (دوباره‌ثبت = باگ در bootstrap) */
    public static function set(string $namespace, string $key, object $object): void
    {
        if (isset(self::$store[$namespace][$key])) {
            throw new LogicException("کلید «{$namespace}.{$key}» قبلاً در Registry ثبت شده است.");
        }
        self::$store[$namespace][$key] = $object;
    }

    /** خواندن شیء — کلید ناموجود یعنی bootstrap ناقص است؛ صریح خطا می‌دهد */
    public static function get(string $namespace, string $key): object
    {
        return self::$store[$namespace][$key]
            ?? throw new OutOfBoundsException("کلید «{$namespace}.{$key}» در Registry ثبت نشده است.");
    }

    /** آیا این کلید ثبت شده است؟ (بررسی قبل از get در حالت‌های اختیاری) */
    public static function has(string $namespace, string $key): bool
    {
        return isset(self::$store[$namespace][$key]);
    }

    /** خالی‌کردن Registry — برای تست‌ها تا هر تست از وضعیت تمیز شروع شود */
    public static function reset(): void
    {
        self::$store = [];
    }
}
