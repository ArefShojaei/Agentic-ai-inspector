<?php

declare(strict_types=1);

/**
 * الگوریتم‌های جستجو — همه روی آرایه‌ی مرتب مگر خطی؛ همه خالص (pure)
 */

/**
 * جستجوی خطی — زمان O(n)، حافظه O(1)؛ در آرایه‌ی نامرتب تنها گزینه
 * اندیس اولین تطابق یا null
 */
function linear_search(array $items, mixed $target): ?int
{
    foreach ($items as $i => $item) {
        if ($item === $target) {
            return $i;
        }
    }
    return null;
}

/**
 * جستجوی دوجمله‌ای — زمان O(log n)، حافظه O(1)؛ فقط آرایه‌ی مرتب
 * هر مقایسه نصفِ بازه‌ی جستجو را حذف می‌کند.
 */
function binary_search(array $sorted, mixed $target): ?int
{
    $lo = 0;
    $hi = count($sorted) - 1;
    while ($lo <= $hi) {
        $mid = $lo + (($hi - $lo) >> 1);
        if ($sorted[$mid] === $target) {
            return $mid;
        }
        if ($sorted[$mid] < $target) {
            $lo = $mid + 1;
        } else {
            $hi = $mid - 1;
        }
    }
    return null;
}

/**
 * جستجوی پرشی — زمان O(√n) در بدترین حالت، حافظه O(1)
 * بلوک‌های √nتایی را می‌پرد و وقتی از هدف گذشت، درون بلوک خطی جستجو می‌کند.
 * مزیت نسبت به دوجمله‌ای: فقط به عقب‌روی (backward jump) نیاز ندارد.
 */
function jump_search(array $sorted, mixed $target): ?int
{
    $n = count($sorted);
    if ($n === 0) {
        return null;
    }
    $step = (int) ceil(sqrt($n));
    $prev = 0;
    $curr = $step;
    while ($curr < $n && $sorted[min($curr, $n - 1)] < $target) {
        $prev = $curr;
        $curr += $step;
    }
    if ($prev >= $n) {
        return null;
    }
    $end = min($prev + $step, $n);
    for ($i = $prev; $i < $end; $i++) {
        if ($sorted[$i] === $target) {
            return $i;
        }
        if ($sorted[$i] > $target) {
            return null;
        }
    }
    return null;
}

/**
 * جستجوی نمایی — زمان O(log n)، حافظه O(1)
 * ابتدا بازه را ۱،۲،۴،۸... دوبرابر می‌کند تا به هدف برسد، بعد دوجمله‌ای.
 * کاربرد: وقتی هدف نزدیک ابتداست (جستجوی «بی‌نهایت» در جریان داده).
 */
function exponential_search(array $sorted, mixed $target): ?int
{
    $n = count($sorted);
    if ($n === 0) {
        return null;
    }
    if ($sorted[0] === $target) {
        return 0;
    }
    $bound = 1;
    while ($bound < $n && $sorted[$bound] <= $target) {
        $bound *= 2;
    }
    // جستجوی دوجمله‌ای در بازه‌ی (bound/2 .. min(bound, n-1)]
    $lo = intdiv($bound, 2);
    $hi = min($bound, $n - 1);
    while ($lo <= $hi) {
        $mid = $lo + (($hi - $lo) >> 1);
        if ($sorted[$mid] === $target) {
            return $mid;
        }
        if ($sorted[$mid] < $target) {
            $lo = $mid + 1;
        } else {
            $hi = $mid - 1;
        }
    }
    return null;
}

/**
 * جستجو در آرایه‌ی چرخشی — زمان O(log n)، حافظه O(1)
 * آرایه‌ی مرتبِ چرخیده (مثل [31,45,52,7,12,19]): ابتدا نقطه‌ی چرخش را دوجمله‌ای
 * پیدا می‌کنیم، بعد در نیمه‌ی درست جستجوی دوجمله‌ای می‌زنیم.
 */
function rotated_binary_search(array $rotated, mixed $target): ?int
{
    $n = count($rotated);
    if ($n === 0) {
        return null;
    }
    // ۱) یافتن اندیسِ کوچک‌ترین عنصر (نقطه‌ی چرخش) — O(log n)
    $lo = 0;
    $hi = $n - 1;
    while ($lo < $hi) {
        $mid = $lo + (($hi - $lo) >> 1);
        if ($rotated[$mid] > $rotated[$hi]) {
            $lo = $mid + 1;
        } else {
            $hi = $mid;
        }
    }
    $pivot = $lo;
    // ۲) جستجوی دوجمله‌ای روی آرایه‌ی «مجازی» که از pivot شروع می‌شود
    $lo = 0;
    $hi = $n - 1;
    while ($lo <= $hi) {
        $mid = $lo + (($hi - $lo) >> 1);
        $real = ($mid + $pivot) % $n; // نگاشت اندیس مجازی به واقعی
        if ($rotated[$real] === $target) {
            return $real;
        }
        if ($rotated[$real] < $target) {
            $lo = $mid + 1;
        } else {
            $hi = $mid - 1;
        }
    }
    return null;
}
