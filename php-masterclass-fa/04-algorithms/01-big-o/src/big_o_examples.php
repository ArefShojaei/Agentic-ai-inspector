<?php

declare(strict_types=1);

/**
 * نمونه‌های کلاسیک پیچیدگی زمانی — از O(1) تا O(n!)
 *
 * هر تابع عمداً ساده نگه داشته شده تا «شکل رشدِ» هزینه با بزرگ شدن ورودی
 * دیده شود. برای اندازه‌گیری واقعی زمان، project/index.php را اجرا کنید.
 */

/**
 * O(1) — دسترسی به خانه‌ی آرایه با کلید.
 * آرایه‌های PHP در واقع hash table هستند؛ کلید hash می‌شود و مقدار مستقیم پیدا می‌شود،
 * چه ۱۰ عنصر داشته باشیم چه ۱۰ میلیون. زمانِ ثابت.
 */
function get_element(array $items, int|string $key): mixed
{
    return $items[$key];
}

/**
 * O(log n) — جستجوی دوجمله‌ای در آرایه‌ی مرتب.
 * هر گام نصفِ فضای جستجو حذف می‌شود؛ برای یک میلیون عنصر فقط ~۲۰ گام لازم است.
 */
function binary_contains(array $sortedItems, mixed $target): bool
{
    $lo = 0;
    $hi = count($sortedItems) - 1;
    while ($lo <= $hi) {
        $mid = intdiv($lo + $hi, 2);
        if ($sortedItems[$mid] === $target) {
            return true;
        }
        if ($sortedItems[$mid] < $target) {
            $lo = $mid + 1;
        } else {
            $hi = $mid - 1;
        }
    }
    return false;
}

/**
 * O(n) — یک گذرِ خطی روی کل ورودی؛ هر عنصر دقیقاً یک‌بار دیده می‌شود.
 */
function sum_all(array $items): int|float
{
    $sum = 0;
    foreach ($items as $item) {
        $sum += $item;
    }
    return $sum;
}

/**
 * O(n²) — جفت‌های تکراری با دو حلقه‌ی تو در تو.
 * حلقه‌ی داخلی برای هر i دوباره از اول شروع می‌شود؛ n×n مقایسه.
 * (نسخه‌ی O(n) همین کار در project/index.php با hash ساخته می‌شود.)
 */
function has_duplicate_nested(array $items): bool
{
    $n = count($items);
    for ($i = 0; $i < $n; $i++) {
        for ($j = $i + 1; $j < $n; $j++) {
            if ($items[$i] === $items[$j]) {
                return true;
            }
        }
    }
    return false;
}

/**
 * O(n²) — جستجوی خطیِ واقعی که با دو حلقه پیاده شده است.
 * این همان «جستجوی دوبار-حلقه‌ای» است: به‌ازای هر عنصر، یک حلقه‌ی کامل
 * روی کل آرایه می‌زنیم تا مطمئن شویم عنصر i هم‌ارز j پیدا می‌شود.
 */
function nested_search(array $items, mixed $target): ?int
{
    $n = count($items);
    for ($i = 0; $i < $n; $i++) {
        for ($j = 0; $j < $n; $j++) {
            // حتی وقتی عنصر پیدا شده، حلقه‌ی بیرونی کارش تمام نمی‌شود —
            // این همان هزینه‌ی پنهانی است که O(n²) می‌سازد.
            if ($items[$i] === $target && $items[$j] === $items[$i]) {
                return $i;
            }
        }
    }
    return null;
}

/**
 * O(2ⁿ) — فیبوناچی بازگشتی بدون حافظه.
 * هر فراخوانی دو فراخوانی تازه می‌زند؛ درختِ فراخوانی در هر عمق دو برابر می‌شود.
 * fib(40) یعنی بیش از ۲ میلیارد فراخوانی — و این فقط عدد ۴۰ است!
 */
function fib_naive(int $n): int
{
    return $n <= 1 ? $n : fib_naive($n - 1) + fib_naive($n - 2);
}

/**
 * O(n!) — شمارش جایگشت‌ها با تولیدِ همه‌ی آن‌ها.
 * هر عنصر جدید، تعداد شاخه‌ها را در «تعداد عناصر» ضرب می‌کند.
 * ۸ عنصر → ۴۰,۳۲۰ حالت؛ ۱۰ عنصر → ۳,۶۲۸,۸۰۰؛ ۱۳ عنصر → میلیارد حالت.
 */
function count_permutations(array $items): int
{
    $count = 0;
    permute($items, [], $count);
    return $count;
}

/** تابع کمکی بازگشتی برای شمارش جایگشت‌ها */
function permute(array $remaining, array $chosen, int &$count): void
{
    if ($remaining === []) {
        $count++;
        return;
    }
    foreach ($remaining as $key => $item) {
        $rest = $remaining;
        unset($rest[$key]);
        permute(array_values($rest), [...$chosen, $item], $count);
    }
}

/**
 * O(n) به‌جای O(n²) — جستجوی تکراری با یک گذر، به کمک hash آرایه‌ی PHP.
 * isset روی کلید آرایه O(1) است چون آرایه‌ی PHP خودش hash table است.
 * این «ترفند» PHP است که الگوریتم را از n² به n می‌رساند.
 */
function first_duplicate_hash(array $items): mixed
{
    $seen = [];
    foreach ($items as $item) {
        if (isset($seen[$item])) {
            return $item;
        }
        $seen[$item] = true;
    }
    return null;
}
