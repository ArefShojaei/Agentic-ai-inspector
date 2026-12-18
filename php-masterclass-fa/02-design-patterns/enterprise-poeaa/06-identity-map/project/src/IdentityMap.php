<?php

declare(strict_types=1);

/**
 * نقشه‌ی هویت (Identity Map) — «هر رکورد، فقط یک شیء زنده در جلسه».
 * کلید ترکیبی کلاس + شناسه به یک نمونه‌ی واحد نگاشت می‌شود.
 */
final class IdentityMap
{
    /** @var array<string, array<int, object>> کلاس → (شناسه → شیء) */
    private array $map = [];

    /** شیء ذخیره‌شده برای این کلاس/شناسه را برمی‌گرداند (null اگر نبود) */
    public function get(string $class, int $id): ?object
    {
        return $this->map[$class][$id] ?? null;
    }

    /** ثبت شیء در نقشه — اگر قبلاً بوده، همان قبلی می‌ماند */
    public function put(string $class, int $id, object $object): object
    {
        return $this->map[$class][$id] ??= $object;
    }

    public function contains(string $class, int $id): bool
    {
        return isset($this->map[$class][$id]);
    }

    /** تعداد کل اشیاء نگهداری‌شده (برای خروجی آموزشی) */
    public function size(): int
    {
        return array_sum(array_map('count', $this->map));
    }
}
