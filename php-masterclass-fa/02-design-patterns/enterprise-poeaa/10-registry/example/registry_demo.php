<?php

declare(strict_types=1);

/**
 * دموی مینیمال Registry — همه‌چیز در یک فایل.
 * اشیاء پرمصرف با کلید ثبت می‌شوند و هر جای برنامه با همان کلید برداشته می‌شوند.
 */

final class Registry
{
    /** نگه‌دارنده‌ی اشیاء: namespace سپس کلید سپس خودِ شیء */
    private static array $store = [];

    /** درج شیء — کلید تکراری مجاز نیست */
    public static function set(string $namespace, string $key, object $object): void
    {
        if (isset(self::$store[$namespace][$key])) {
            throw new LogicException("کلید «{$namespace}.{$key}» قبلاً در Registry ثبت شده است.");
        }
        self::$store[$namespace][$key] = $object;
    }

    /** خواندن شیء — کلید ناموجود مجاز نیست */
    public static function get(string $namespace, string $key): object
    {
        return self::$store[$namespace][$key]
            ?? throw new OutOfBoundsException("کلید «{$namespace}.{$key}» در Registry ثبت نشده است.");
    }

    /** آیا این کلید ثبت شده است؟ */
    public static function has(string $namespace, string $key): bool
    {
        return isset(self::$store[$namespace][$key]);
    }
}

// ----- شبیه‌سازی دو شیء پرمصرف: تنظیمات و لاگر -----
$config = new ArrayObject(['app_name' => 'فروشگاه‌بوک', 'debug' => true]);
$logger = new ArrayObject(['lines' => []]);

// ۱) ثبت در Registry — با namespace: 'config' و 'log'
Registry::set('config', 'app', $config);
Registry::set('log', 'default', $logger);

// ۲) خواندن از هر جای برنامه — بدون پاس‌دادن به سازنده‌ی هیچ کلاسی
echo 'نام اپ: ', Registry::get('config', 'app')['app_name'], "\n";

// ۳) دو بار get → همان یک instance (===)
$a = Registry::get('log', 'default');
$b = Registry::get('log', 'default');
echo 'همان instance؟ ', ($a === $b ? 'بله' : 'نه'), "\n";

// ۴) has
echo 'has(config, app): ', (Registry::has('config', 'app') ? 'دارد' : 'ندارد'), "\n";
echo 'has(db, primary): ', (Registry::has('db', 'primary') ? 'دارد' : 'ندارد'), "\n";

// ۵) کلید تکراری → Exception
try {
    Registry::set('config', 'app', $config);
} catch (LogicException $e) {
    echo 'خطای کلید تکراری: ', $e->getMessage(), "\n";
}

// ۶) کلید ناموجود → Exception
try {
    Registry::get('db', 'primary');
} catch (OutOfBoundsException $e) {
    echo 'خطای کلید ناموجود: ', $e->getMessage(), "\n";
}
