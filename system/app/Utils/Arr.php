<?php

/**
 * ابزارهای آرایه (Array Helpers)
 * ---------------------------------
 * کارهای پرتکرار روی آرایه‌ها با خوانایی بالاتر.
 */

declare(strict_types=1);

namespace App\Utils;

final class Arr
{
    /** گرفتن مقدار با کلید نقطه‌دار (مثل config) */
    public static function get(array $array, string $key, mixed $default = null): mixed
    {
        $current = $array;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return $default;
            }
            $current = $current[$segment];
        }
        return $current;
    }

    /** قرار دادن مقدار با کلید نقطه‌دار */
    public static function set(array &$array, string $key, mixed $value): void
    {
        $segments = explode('.', $key);
        $target = &$array;

        foreach ($segments as $i => $segment) {
            if ($i === count($segments) - 1) {
                $target[$segment] = $value;
                break;
            }
            if (!isset($target[$segment]) || !is_array($target[$segment])) {
                $target[$segment] = [];
            }
            $target = &$target[$segment];
        }
    }

    /** فقط کلیدهای خواسته‌شده را نگه بده (برای پاک‌سازی payload ورودی) */
    public static function only(array $array, array $keys): array
    {
        return array_intersect_key($array, array_flip($keys));
    }

    /** حذف کلیدهای داده‌شده */
    public static function except(array $array, array $keys): array
    {
        return array_diff_key($array, array_flip($keys));
    }

    /** مسطح‌کردن آرایه چندبعدی یک سطحی */
    public static function flatten(array $array): array
    {
        $result = [];
        array_walk_recursive($array, static function (mixed $item) use (&$result): void {
            $result[] = $item;
        });
        return $result;
    }

    /** گروه‌بندی آیتم‌ها بر اساس یک کلید */
    public static function groupBy(array $array, string|callable $key): array
    {
        $grouped = [];
        foreach ($array as $item) {
            $groupKey = is_callable($key) ? $key($item) : (is_array($item) ? $item[$key] : null);
            $grouped[$groupKey][] = $item;
        }
        return $grouped;
    }

    /** اولین آیتمی که شرط را پاس کند */
    public static function first(array $array, callable $callback): mixed
    {
        foreach ($array as $item) {
            if ($callback($item)) {
                return $item;
            }
        }
        return null;
    }
}
