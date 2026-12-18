<?php

declare(strict_types=1);

/**
 * برنامه‌نویسی پویا (Dynamic Programming) — سه تکنیک اصلی:
 * ۱) بازگشتیِ ساده (بدون memo): دوباره‌حسابیِ انفجاری
 * ۲) بالا-به-پایین (Top-Down / Memoization): همان بازگشت + کش کردن زیرمسئله‌ها
 * ۳) پایین-به-بالا (Bottom-Up / Tabulation): پر کردن جدول از حالت‌های کوچک
 */

// ───────────────────────── فیبوناچی: سه نسخه ─────────────────────────

/**
 * فیبوناچیِ بازگشتیِ خام — O(2^n) زمان؛ هر زیرمسئله بارها دوباره حساب می‌شود
 * fib(30) یعنی بیش از یک میلیون فراخوانی تکراری — درخواست‌های زیر ۱۰۰ عملاً تا آخر عمر جواب نمی‌دهند.
 */
function fib_naive(int $n): int
{
    return $n <= 1 ? $n : fib_naive($n - 1) + fib_naive($n - 2);
}

/**
 * فیبوناچی با حافظه‌سازی (Memoization) — بالا-به-پایین، O(n) زمان و O(n) حافظه
 * اولین بروش زیرمسئله را حساب می‌کنیم و در $memo نگه می‌داریم؛ دفعات بعد فقط خواندن است.
 */
function fib_memo(int $n, array &$memo = []): int
{
    if ($n <= 1) {
        return $n;
    }
    if (isset($memo[$n])) {
        return $memo[$n]; // زیرمسئله‌ی قبلاً حل‌شده — دیگر بازگشتی نداریم
    }
    return $memo[$n] = fib_memo($n - 1, $memo) + fib_memo($n - 2, $memo);
}

/**
 * فیبوناچی پایین-به-بالا (جدولی) — O(n) زمان، O(1) حافظه
 * به‌جای جدول کامل، فقط دو سطر آخر را نگه می‌داریم؛ از بازگشت هم خبری نیست.
 */
function fib_bottom_up(int $n): int
{
    if ($n <= 1) {
        return $n;
    }
    $prev = 0;
    $curr = 1;
    for ($i = 2; $i <= $n; $i++) {
        [$prev, $curr] = [$curr, $prev + $curr];
    }
    return $curr;
}

// ───────────────────────── کوله‌پشتی 0/1 ─────────────────────────

/**
 * کوله‌پشتی ۰/۱ — O(n × W) زمان و حافظه؛ n = تعداد اقلام، W = ظرفیت
 * dp[i][c] = بیشترین ارزش با i قلمِ اول و ظرفیتِ c.
 * برگرداندن: ['value' => بیشینه ارزش، 'items' => اندیس اقلام انتخاب‌شده]
 */
function knapsack_01(array $weights, array $values, int $capacity): array
{
    $n = count($weights);
    // سطر صفرم همه صفر است: بدون قلم، ارزشی هم نیست
    $dp = [];
    for ($i = 0; $i <= $n; $i++) {
        $dp[$i] = array_fill(0, $capacity + 1, 0);
    }
    for ($i = 1; $i <= $n; $i++) {
        for ($c = 0; $c <= $capacity; $c++) {
            $best = $dp[$i - 1][$c]; // قلم i را برنمی‌داریم
            if ($weights[$i - 1] <= $c) {
                // قلم i را برمی‌داریم: ارزشش + بهترینِ باقیمانده‌ی ظرفیت
                $with = $dp[$i - 1][$c - $weights[$i - 1]] + $values[$i - 1];
                $best = max($best, $with);
            }
            $dp[$i][$c] = $best;
        }
    }
    // بازسازی اقلام انتخاب‌شده با حرکت رو-به-عقب روی جدول
    $items = [];
    $c = $capacity;
    for ($i = $n; $i >= 1; $i--) {
        if ($dp[$i][$c] !== $dp[$i - 1][$c]) { // یعنی قلم i حتماً برده شده
            $items[] = $i - 1;
            $c -= $weights[$i - 1];
        }
    }
    return ['value' => $dp[$n][$capacity], 'items' => array_reverse($items)];
}

// ───────────────────────── طولانی‌ترین زیررشته‌ی مشترک (LCS) ─────────────────────────

/**
 * طول LCS — O(m × n) زمان و حافظه؛ روی دنباله‌های دلخواه (خط متن، کاراکتر، ...)
 * dp[i][j] = طول LCSِ a[i..] و b[j..]؛ از انتهای دنباله‌ها به عقب پر می‌شود.
 */
function lcs_length(array $a, array $b): int
{
    return lcs_matrix($a, $b)[0][0];
}

/** ساخت جدول LCS (از راست-پایین به چپ-بالا) برای بازسازی زیررشته */
function lcs_matrix(array $a, array $b): array
{
    $m = count($a);
    $n = count($b);
    $dp = array_fill(0, $m + 1, array_fill(0, $n + 1, 0));
    for ($i = $m - 1; $i >= 0; $i--) {
        for ($j = $n - 1; $j >= 0; $j--) {
            $dp[$i][$j] = $a[$i] === $b[$j]
                ? $dp[$i + 1][$j + 1] + 1
                : max($dp[$i + 1][$j], $dp[$i][$j + 1]);
        }
    }
    return $dp;
}

/**
 * خودِ زیررشته‌ی مشترکِ بلندترین — O(m × n)
 * با جدول LCS و حرکت از ابتدا، مسیر مشترک را برمی‌داریم.
 */
function lcs_sequence(array $a, array $b): array
{
    $dp = lcs_matrix($a, $b);
    $out = [];
    $i = 0;
    $j = 0;
    while ($i < count($a) && $j < count($b)) {
        if ($a[$i] === $b[$j]) {
            $out[] = $a[$i];
            $i++;
            $j++;
        } elseif ($dp[$i + 1][$j] >= $dp[$i][$j + 1]) {
            $i++;
        } else {
            $j++;
        }
    }
    return $out;
}

/**
 * دیفِ دو نسخه از یک متن (خط به خط) بر پایه‌ی LCS — O(m × n)
 * هر خط یکی از سه عملیات است:
 *   ' ' = بی‌تغییر، '-' = فقط در نسخه‌ی قدیم، '+' = فقط در نسخه‌ی جدید
 * در تعارضِ امتیاز مسیر، اول «درج» را انتخاب می‌کنیم تا دیف طبیعی‌تر شود.
 */
function diff_lines(array $oldLines, array $newLines): array
{
    $dp = lcs_matrix($oldLines, $newLines);
    $ops = [];
    $i = 0;
    $j = 0;
    while ($i < count($oldLines) && $j < count($newLines)) {
        if ($oldLines[$i] === $newLines[$j]) {
            $ops[] = ['op' => ' ', 'line' => $oldLines[$i]];
            $i++;
            $j++;
        } elseif ($dp[$i][$j + 1] > $dp[$i + 1][$j]) {
            $ops[] = ['op' => '+', 'line' => $newLines[$j]];
            $j++;
        } else {
            $ops[] = ['op' => '-', 'line' => $oldLines[$i]];
            $i++;
        }
    }
    for (; $i < count($oldLines); $i++) {
        $ops[] = ['op' => '-', 'line' => $oldLines[$i]];
    }
    for (; $j < count($newLines); $j++) {
        $ops[] = ['op' => '+', 'line' => $newLines[$j]];
    }
    return $ops;
}

// ───────────────────────── فاصله‌ی ویرایش (Levenshtein) ─────────────────────────

/**
 * فاصله‌ی ویرایش لِوِنشتاین — O(m × n) زمان، O(n) حافظه (فقط دو سطر جدول)
 * کمینه‌ی تعداد حذف/درج/جایگزینی برای تبدیل a به b؛ با mb کاراکترهای فارسی را درست می‌شمارد.
 */
function levenshtein_distance(string $a, string $b): int
{
    $aChars = mb_str_split($a);
    $bChars = mb_str_split($b);
    $n = count($bChars);
    if ($aChars === []) {
        return $n; // فقط درج
    }
    if ($bChars === []) {
        return count($aChars); // فقط حذف
    }
    // سطر قبلی: فاصله‌ی پیشوندهای a تا سطر جاری با b[0..]
    $prev = range(0, $n);
    $curr = array_fill(0, $n + 1, 0);
    foreach ($aChars as $i => $ac) {
        $curr[0] = $i + 1; // تبدیل a[0..i] به رشته‌ی تهی = همه حذف
        foreach ($bChars as $j => $bc) {
            $cost = $ac === $bc ? 0 : 1;
            $curr[$j + 1] = min(
                $curr[$j] + 1,        // درج
                $prev[$j + 1] + 1,    // حذف
                $prev[$j] + $cost,    // جایگزینی یا تطابق
            );
        }
        [$prev, $curr] = [$curr, $prev];
    }
    return $prev[$n];
}
