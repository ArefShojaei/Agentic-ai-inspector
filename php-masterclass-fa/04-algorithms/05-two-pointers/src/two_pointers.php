<?php

declare(strict_types=1);

/**
 * تکنیک دو-اشاره‌گر و پنجره‌ی لغزان
 */

/**
 * جفت با جمع مشخص — O(n) زمان (بعد از مرتب‌سازی O(n log n))، O(1) حافظه
 * دو اشاره‌گر از دو سر؛ جمع کم است چپ جلو می‌رود، زیاد است راست عقب.
 * ورودی باید مرتب باشد.
 * خروجی: [اندیس اول، اندیس دوم] یا null
 */
function pair_with_sum(array $sorted, int|float $target): ?array
{
    $lo = 0;
    $hi = count($sorted) - 1;
    while ($lo < $hi) {
        $sum = $sorted[$lo] + $sorted[$hi];
        if ($sum === $target) {
            return [$lo, $hi];
        }
        if ($sum < $target) {
            $lo++;
        } else {
            $hi--;
        }
    }
    return null;
}

/**
 * حذف تکراری‌ها از آرایه‌ی مرتب — O(n) زمان، O(1) حافظه (نسبت به خروجی)
 * اشاره‌گر کند (j) آخرین عنصرِ یکتای نوشته‌شده را نگه می‌دارد؛
 * اشاره‌گر تند (i) اولین عنصرِ متفاوت بعدی را پیدا می‌کند.
 */
function remove_duplicates_sorted(array $sorted): array
{
    if ($sorted === []) {
        return [];
    }
    $out = [$sorted[0]];
    for ($i = 1, $n = count($sorted); $i < $n; $i++) {
        if ($sorted[$i] !== $out[count($out) - 1]) {
            $out[] = $sorted[$i];
        }
    }
    return $out;
}

/**
 * طولانی‌ترین زیررشته بدون تکرار — پنجره‌ی لغزان، O(n) زمان، O(k) حافظه (k = الفبای ورودی)
 * پنجره [left..right] را باز می‌کنیم تا کاراکتر تکراری بیاید؛ آن‌وقت left را
 * تا بعد از آخرین تکرارِ کاراکترِ مزاحم می‌پرانیم. با آرایه‌ی hash، جستجوی «آخرین جای دیدن» O(1) است.
 * خروجی: [زیررشته, طول]
 */
function longest_unique_substring(string $text): array
{
    $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $lastAt = [];
    $left = 0;
    $bestStart = 0;
    $bestLen = 0;
    foreach ($chars as $right => $ch) {
        if (isset($lastAt[$ch]) && $lastAt[$ch] >= $left) {
            $left = $lastAt[$ch] + 1;
        }
        $lastAt[$ch] = $right;
        if ($right - $left + 1 > $bestLen) {
            $bestLen = $right - $left + 1;
            $bestStart = $left;
        }
    }
    return [implode('', array_slice($chars, $bestStart, $bestLen)), $bestLen];
}

/**
 * بیشینه‌ی زیرآرایه (الگوریتم کادانه) — O(n) زمان، O(1) حافظه
 * در هر خانه: یا زنجیره‌ی قبلی را ادامه می‌دهیم یا از همین خانه شروع تازه.
 * خروجی: [بیشینه, اندیس شروع, اندیس پایان]
 */
function kadane(array $numbers): array
{
    if ($numbers === []) {
        return [0, -1, -1];
    }
    $best = $numbers[0];
    $current = $numbers[0];
    $start = 0;
    $bestStart = 0;
    $bestEnd = 0;
    for ($i = 1, $n = count($numbers); $i < $n; $i++) {
        if ($current + $numbers[$i] < $numbers[$i]) {
            $current = $numbers[$i];
            $start = $i;
        } else {
            $current += $numbers[$i];
        }
        if ($current > $best) {
            $best = $current;
            $bestStart = $start;
            $bestEnd = $i;
        }
    }
    return [$best, $bestStart, $bestEnd];
}
