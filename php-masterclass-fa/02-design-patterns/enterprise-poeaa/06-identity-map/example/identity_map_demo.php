<?php

declare(strict_types=1);

/**
 * دموی مینیمال Identity Map — همه‌چیز در یک فایل.
 * نقشه‌ای که «کلاس + شناسه» را به تنها یک نمونه‌ی موجود گره می‌زند.
 */

/** موجودیت ساده */
final class City
{
    public function __construct(
        public readonly int $id,
        public string $name,
    ) {
    }
}

/** نقشه‌ی هویت */
final class CityIdentityMap
{
    /** @var array<int, City> */
    private array $instances = [];

    /** اگر در نقشه است همان را بده؛ وگرنه از «دیتابیس» بساز و نگه دار */
    public function getOrCreate(int $id, callable $loader): City
    {
        return $this->instances[$id] ??= $loader($id);
    }
}

// ----- اجرای دمو -----
/** شبیه دیتابیس: هر بار یک نمونه‌ی جدید می‌سازد (مثل هر SELECT واقعی) */
$db = static fn (int $id): City => new City($id, ['تهران', 'شیراز', 'تبریز'][$id - 1]);

$map = new CityIdentityMap();

$first  = $map->getOrCreate(1, $db);
$second = $map->getOrCreate(1, $db); // بدون رفت‌وبرگشت به دیتابیس

var_export($first === $second);  // true
echo "\n";

$first->name = 'تهران (کلان‌شهر)';
echo 'نام از نمونه‌ی دوم: ' . $second->name . "\n"; // تغییر دیده می‌شود
