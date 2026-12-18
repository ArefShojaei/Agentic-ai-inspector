<?php

declare(strict_types=1);

/**
 * بازگشت (Recursion) — ابزارها و الگوهای پایه
 */

/**
 * فاکتوریل بازگشتی ساده — O(n) زمان، O(n) عمق استک
 * تا n=20 با int های ۶۴ بیتی مشکلی نیست؛ بعدش سرریز می‌شود.
 */
function factorial_recursive(int $n): int
{
    return $n <= 1 ? 1 : $n * factorial_recursive($n - 1);
}

/**
 * فاکتوریل با پارامتر تجمعی (accumulator) — O(n) زمان، O(n) عمق استک
 * فراخوانی بازگشتی در «آخرِ» تابع است (tail-call)؛ اما هشدار:
 * موتور PHP فراخوانی انتهایی را بهینه نمی‌کند (tail-call optimization ندارد)
 * و استک همان‌قدر رشد می‌کند — این نسخه فقط «برای خوانایی» الگوی accumulator است.
 */
function factorial_accumulator(int $n, int $acc = 1): int
{
    return $n <= 1 ? $acc : factorial_accumulator($n - 1, $acc * $n);
}

/** فاکتوریل تکراری — O(n) زمان، O(1) حافظه؛ در PHP همیشه امن‌ترین حالت */
function factorial_iterative(int $n): int
{
    $acc = 1;
    for ($i = 2; $i <= $n; $i++) {
        $acc *= $i;
    }
    return $acc;
}

/**
 * برج‌های هانوی — O(2ⁿ) تعداد حرکت، O(n) عمق استک
 * هر n یک واحد اضافه شود، تعداد حرکت‌ها دو برابر می‌شود: 2ⁿ - 1
 * onMove برای هر حرکت صدا زده می‌شود (callable-پذیر بودن).
 */
function hanoi(int $n, string $from, string $to, string $via, ?callable $onMove = null): int
{
    if ($n === 0) {
        return 0;
    }
    $moves = hanoi($n - 1, $from, $via, $to, $onMove);
    if ($onMove) { $onMove($n, $from, $to); }
    $moves++;
    return $moves + hanoi($n - 1, $via, $to, $from, $onMove);
}

/**
 * پیمایش بازگشتی درختِ تو در تو (آرایه از آرایه‌ها) — O(n) روی تعداد گره‌ها
 * ساختار گره: ['name' => ..., 'children' => [گره‌ها...]]
 */
function tree_walk_recursive(array $node, int $depth, callable $visit): void
{
    $visit($node['name'], $depth);
    foreach ($node['children'] ?? [] as $child) {
        tree_walk_recursive($child, $depth + 1, $visit);
    }
}

/**
 * همان پیمایش با استک صریح — O(n) زمان، O(h) حافظه‌ی کنترل‌شده
 * مزیت: هیچ فروپاشی استکی ممکن نیست؛ عمق هر چقدر هم باشد فقط یک آرایه است.
 */
function tree_walk_iterative(array $root, callable $visit): void
{
    $stack = [[$root, 0]];
    while ($stack !== []) {
        [$node, $depth] = array_pop($stack);
        $visit($node['name'], $depth);
        foreach (array_reverse($node['children'] ?? []) as $child) {
            $stack[] = [$child, $depth + 1];
        }
    }
}

/**
 * جمع مقادیر برگ درخت — O(n) زمان، O(h) عمق استک (h = ارتفاع درخت)
 * الگوی «بازگشت = راه‌حل طبیعی»: هر گره، جمعِ فرزندانش را می‌پرسد.
 */
function tree_sum(array $node): int
{
    $total = $node['size'] ?? 0;
    foreach ($node['children'] ?? [] as $child) {
        $total += tree_sum($child);
    }
    return $total;
}
