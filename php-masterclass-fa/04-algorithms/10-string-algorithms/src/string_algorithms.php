<?php

declare(strict_types=1);

/**
 * الگوریتم‌های رشته — جستجوی الگو و بلندترین دنباله‌ی متقارن
 * نکته‌ی UTF-8: جستجوی «بایت به بایت» برای یافتن زیررشته‌ی دقیق فارسی کاملاً درست است،
 * چون کدگذاری UTF-8 خودهمگام (self-synchronizing) است؛ اندیس‌های برگشتی بایتی‌اند.
 */

/**
 * جستجوی ساده (Naive) — O(n × m) زمان، O(1) حافظه‌ی اضافه
 * در هر موقعیت، الگو را حرف‌به‌حرف با متن مقایسه می‌کنیم؛ ساده اما در بدترین حالت کند.
 * خروجی: فهرست اندیس‌های بایتیِ همه‌ی رخدادها (از جمله هم‌پوشان).
 */
function naive_search(string $text, string $pattern): array
{
    $n = strlen($text);
    $m = strlen($pattern);
    $hits = [];
    if ($m === 0 || $m > $n) {
        return $hits;
    }
    for ($i = 0; $i <= $n - $m; $i++) {
        $j = 0;
        while ($j < $m && $text[$i + $j] === $pattern[$j]) {
            $j++;
        }
        if ($j === $m) {
            $hits[] = $i; // کل الگو از این موقعیت مطابقت کرد
        }
    }
    return $hits;
}

/**
 * تابع شکست KMP (LPS) — O(m)
 * lps[i] = طول بلندترین پیشوندهای درستِ الگو که هم‌زمان پسوندِ الگو تا جایگاه i است.
 * مثال: برای «ababd» → [0, 0, 1, 2, 0]
 */
function kmp_lps(string $pattern): array
{
    $m = strlen($pattern);
    $lps = array_fill(0, $m, 0);
    $len = 0; // طول تطابقِ فعلی پیشوند
    for ($i = 1; $i < $m; $i++) {
        while ($len > 0 && $pattern[$i] !== $pattern[$len]) {
            $len = $lps[$len - 1]; // عقب‌جویی هوشمند: از جدول خودمان
        }
        if ($pattern[$i] === $pattern[$len]) {
            $len++;
        }
        $lps[$i] = $len;
    }
    return $lps;
}

/**
 * جستجوی KMP (Knuth–Morris–Pratt) — O(n + m) زمان، O(m) حافظه
 * بعد از هر عدم تطابق، با جدول LPS می‌دانیم الگو چقدر باید «جلو بیفتد»؛
 * دیگر هیچ بایتی از متن دوباره خوانده نمی‌شود.
 */
function kmp_search(string $text, string $pattern): array
{
    $n = strlen($text);
    $m = strlen($pattern);
    if ($m === 0 || $m > $n) {
        return [];
    }
    $lps = kmp_lps($pattern);
    $hits = [];
    $j = 0; // تعداد بایت‌های منطبق‌شده از الگو
    for ($i = 0; $i < $n; $i++) {
        while ($j > 0 && $text[$i] !== $pattern[$j]) {
            $j = $lps[$j - 1]; // الگو را جلو بیاور، نه متن را
        }
        if ($text[$i] === $pattern[$j]) {
            $j++;
        }
        if ($j === $m) {
            $hits[] = $i - $m + 1; // پایان تطابق؛ ثبت ابتدای آن
            $j = $lps[$j - 1]; // ادامه برای رخدادهای هم‌پوشان
        }
    }
    return $hits;
}

/**
 * جستجوی رابین-کارپ (Rabin-Karp) — میانگین O(n + m)، بدترین O(n × m)
 * هش غلتان: هش پنجره‌ی فعلی متن را با هش الگو مقایسه می‌کنیم؛
 * فقط وقتی هش‌ها برابر شدند مقایسه‌ی حرفی برای اطمینان انجام می‌شود.
 */
function rabin_karp_search(string $text, string $pattern): array
{
    $n = strlen($text);
    $m = strlen($pattern);
    if ($m === 0 || $m > $n) {
        return [];
    }
    $base = 256;           // الفبای بایت
    $mod = 1_000_000_007;  // عدد اول بزرگ برای کاهش برخورد هش
    $patHash = 0;
    $txtHash = 0;
    $h = 1; // base^(m-1) mod mod — برای حذف بایتِ اولِ پنجره
    for ($i = 0; $i < $m; $i++) {
        $patHash = ($patHash * $base + ord($pattern[$i])) % $mod;
        $txtHash = ($txtHash * $base + ord($text[$i])) % $mod;
        if ($i < $m - 1) {
            $h = ($h * $base) % $mod;
        }
    }
    $hits = [];
    for ($i = 0; $i <= $n - $m; $i++) {
        if ($txtHash === $patHash && substr_compare($text, $pattern, $i, $m) === 0) {
            $hits[] = $i; // هش برابر بود و مقایسه‌ی حرفی هم تأیید کرد
        }
        if ($i < $n - $m) {
            // غلتاندن هش: بایت اول را خارج و بایت بعدی را وارد کن
            $txtHash = (((($txtHash - ord($text[$i]) * $h) % $mod) + $mod) % $mod * $base + ord($text[$i + $m])) % $mod;
        }
    }
    return $hits;
}

/**
 * بلندترین زیررشته‌ی متقارن (پالیندروم) با الگوریتم ماناکر — O(n)
 * کار می‌کند روی آرایه‌ی کاراکترها (چندبایتی)؛ خروجی: خودِ رشته‌ی متقارن.
 * ترفند: بین کاراکترها جداکننده‌ی «#» می‌گذاریم تا تقارن زوج/فرد یکجا مدیریت شود.
 */
function manacher_longest_palindrome(string $s): string
{
    $chars = mb_str_split($s);
    if ($chars === []) {
        return '';
    }
    // رشته‌ی تبدیل‌شده: # a # b # a #
    $t = ['#'];
    foreach ($chars as $c) {
        $t[] = $c;
        $t[] = '#';
    }
    $n = count($t);
    $p = array_fill(0, $n, 0); // p[i] = شعاع تقارن حول t[i]
    $center = 0;
    $right = 0; // راست‌ترین مرز تقارنِ دیده‌شده
    $bestLen = 0;
    $bestCenter = 0;
    for ($i = 0; $i < $n; $i++) {
        if ($i < $right) {
            // از تقارنِ آینه‌مان ( حول center ) دوباره استفاده می‌کنیم
            $p[$i] = min($right - $i, $p[2 * $center - $i]);
        }
        // تلاش برای گسترش تقارن حول i
        while ($i - $p[$i] - 1 >= 0 && $i + $p[$i] + 1 < $n
            && $t[$i - $p[$i] - 1] === $t[$i + $p[$i] + 1]) {
            $p[$i]++;
        }
        if ($i + $p[$i] > $right) {
            $center = $i;
            $right = $i + $p[$i];
        }
        if ($p[$i] > $bestLen) {
            $bestLen = $p[$i];
            $bestCenter = $i;
        }
    }
    // نگاشت شعاعِ بهترین مرکز به طول واقعی در رشته‌ی اصلی: p = طول زیررشته
    $start = intdiv($bestCenter - $bestLen, 2);
    return implode('', array_slice($chars, $start, $bestLen));
}
