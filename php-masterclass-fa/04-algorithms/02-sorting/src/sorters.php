<?php

declare(strict_types=1);

/**
 * پیاده‌سازی مرتب‌سازی‌های کلاسیک — هر تابع یک الگوریتم
 * همه‌ی توابع «خالص» (pure) هستند: ورودی را دست نمی‌زنند و آرایه‌ی جدید برمی‌گردانند.
 */

/**
 * مرتب‌سازی حبابی — O(n²) زمان، O(1) حافظه‌ی اضافه (بدترین حالت n²/۲ مقایسه و تعویض)
 * با پرچمِ early-exit اگر پاسِ حالی تعویضی رخ نداد، در ورودیِ از قبل مرتب O(n) می‌شود.
 */
function bubble_sort(array $items): array
{
    $a = $items;
    $n = count($a);
    for ($i = 0; $i < $n - 1; $i++) {
        $swapped = false;
        for ($j = 0; $j < $n - 1 - $i; $j++) {
            if ($a[$j] > $a[$j + 1]) {
                [$a[$j], $a[$j + 1]] = [$a[$j + 1], $a[$j]];
                $swapped = true;
            }
        }
        if (!$swapped) {
            break; // ورودی از قبل مرتب بود — O(n)
        }
    }
    return $a;
}

/**
 * مرتب‌سازی انتخابی — O(n²) زمان در همه‌ی حالات، O(1) حافظه
 * در هر پاس کوچک‌ترین عنصرِ باقی‌مانده پیدا و به جایش می‌رود؛ تعویض کم، مقایسه زیاد.
 */
function selection_sort(array $items): array
{
    $a = $items;
    $n = count($a);
    for ($i = 0; $i < $n - 1; $i++) {
        $min = $i;
        for ($j = $i + 1; $j < $n; $j++) {
            if ($a[$j] < $a[$min]) {
                $min = $j;
            }
        }
        if ($min !== $i) {
            [$a[$i], $a[$min]] = [$a[$min], $a[$i]];
        }
    }
    return $a;
}

/**
 * مرتب‌سازی درجی — O(n²) میانگین/بدترین، O(n) روی ورودیِ تقریباً مرتب، O(1) حافظه
 * مثل مرتب کردن ورق در دست: هر عنصر را در جای درستِ بخش مرتب‌شده فرو می‌بریم.
 * برای آرایه‌های کوچک (تا چند ده عنصر) معمولاً سریع‌ترین انتخابِ ساده است.
 */
function insertion_sort(array $items): array
{
    $a = $items;
    $n = count($a);
    for ($i = 1; $i < $n; $i++) {
        $key = $a[$i];
        $j = $i - 1;
        while ($j >= 0 && $a[$j] > $key) {
            $a[$j + 1] = $a[$j];
            $j--;
        }
        $a[$j + 1] = $key;
    }
    return $a;
}

/**
 * مرتب‌سازی ادغامی — O(n log n) در بهترین/میانگین/بدترین، O(n) حافظه‌ی اضافه
 * آرایه را نصف می‌کند، هر نیمه را مرتب می‌کند و دو نیمه‌ی مرتب را ادغام می‌کند.
 * پایدار (stable) است؛ ترتیب عناصر برابر حفظ می‌شود.
 */
function merge_sort(array $items): array
{
    if (count($items) <= 1) {
        return $items;
    }
    $mid = intdiv(count($items), 2);
    return merge_arrays(merge_sort(array_slice($items, 0, $mid)), merge_sort(array_slice($items, $mid)));
}

/** ادغام دو آرایه‌ی مرتب — O(n + m) */
function merge_arrays(array $left, array $right): array
{
    $out = [];
    $i = 0;
    $j = 0;
    while ($i < count($left) && $j < count($right)) {
        $out[] = $left[$i] <= $right[$j] ? $left[$i++] : $right[$j++];
    }
    return [...$out, ...array_slice($left, $i), ...array_slice($right, $j)];
}

/**
 * مرتب‌سازی سریع — O(n log n) میانگین، O(n²) بدترین (با پیوت تصادفی تقریباً ناممکن)، O(log n) حافظه‌ی استک
 * یک عنصر (پیوت) انتخاب می‌شود؛ کوچک‌ها چپ، بزرگ‌ها راست؛ بازگشت روی دو طرف.
 */
function quick_sort(array $items): array
{
    $a = $items;
    quick_sort_range($a, 0, count($a) - 1);
    return $a;
}

/** پارتیشن Lomuto با پیوت تصادفی — جلوگیری از بدترین حالتِ ورودیِ مرتب */
function quick_sort_range(array &$a, int $lo, int $hi): void
{
    if ($lo >= $hi) {
        return;
    }
    $r = mt_rand($lo, $hi); // پیوت تصادفی
    [$a[$r], $a[$hi]] = [$a[$hi], $a[$r]];
    $pivot = $a[$hi];
    $i = $lo;
    for ($j = $lo; $j < $hi; $j++) {
        if ($a[$j] < $pivot) {
            [$a[$i], $a[$j]] = [$a[$j], $a[$i]];
            $i++;
        }
    }
    [$a[$i], $a[$hi]] = [$a[$hi], $a[$i]];
    quick_sort_range($a, $lo, $i - 1);
    quick_sort_range($a, $i + 1, $hi);
}

/**
 * مرتب‌سازی هرمی — O(n log n) در همه‌ی حالات، O(1) حافظه
 * آرایه را به max-heap تبدیل می‌کند و بارها بزرگ‌ترین (ریشه) را خارج می‌کند.
 */
function heap_sort(array $items): array
{
    $a = $items;
    $n = count($a);
    // ساخت heap از پایین به بالا: O(n)
    for ($i = intdiv($n, 2) - 1; $i >= 0; $i--) {
        sift_down($a, $i, $n);
    }
    for ($end = $n - 1; $end > 0; $end--) {
        [$a[0], $a[$end]] = [$a[$end], $a[0]]; // ریشه (بزرگ‌ترین) ته آرایه
        sift_down($a, 0, $end);
    }
    return $a;
}

/** فرو بردن عنصر در heap — O(log n) */
function sift_down(array &$a, int $root, int $end): void
{
    while (true) {
        $child = 2 * $root + 1;
        if ($child >= $end) {
            break;
        }
        if ($child + 1 < $end && $a[$child + 1] > $a[$child]) {
            $child++;
        }
        if ($a[$root] >= $a[$child]) {
            break;
        }
        [$a[$root], $a[$child]] = [$a[$child], $a[$root]];
        $root = $child;
    }
}

/**
 * مرتب‌سازی شمارشی — O(n + k) زمان و O(u) حافظه؛ k = دامنه‌ی مقادیر، u = مقادیر متمایز
 * فقط برای اعداد صحیح نامنفی با دامنه‌ی معقول (مثلاً قیمت‌ها به ریال) جواب می‌دهد.
 * نکته‌ی حافظه: فراوانی را با آرایه‌ی «خلوت» (sparse) می‌سازیم — array_fill(0, k)
 * روی دامنه‌ی ۱۰ میلیونی یعنی ~۲۶۸ مگابایت حافظه برای صفرهایی که هرگز استفاده نمی‌شوند؛
 * اینجا فقط مقادیرِ واقعاً موجود کلید آرایه می‌شوند و حافظه به تعداد مقادیر متمایز است.
 */
function counting_sort(array $items, int $maxValue): array
{
    $counts = []; // فراوانیِ خلوت: فقط مقادیرِ موجود حافظه می‌گیرند
    foreach ($items as $v) {
        $counts[$v] = ($counts[$v] ?? 0) + 1;
    }
    // بازسازی خروجی به سبک کلاسیکِ شمارشی: پیمایش دامنه به ترتیب صعودی
    $out = [];
    for ($value = 0; $value <= $maxValue; $value++) {
        if (isset($counts[$value])) {
            for ($i = 0; $i < $counts[$value]; $i++) {
                $out[] = $value;
            }
        }
    }
    return $out;
}

/**
 * مرتب‌سازی پایه (رادیکس) LSD — O(d × (n + b))؛ d رقم، b مبنای شمارش (اینجا ۱۰)
 * برای اعداد صحیح نامنفی؛ رقم به رقم از یکان شمارشی مرتب می‌کنیم.
 * وقتی d (تعداد ارقام) ثابت باشد، عملاً خطی است.
 */
function radix_sort(array $items): array
{
    if ($items === []) {
        return [];
    }
    $max = max($items);
    $a = $items;
    for ($exp = 1; intdiv($max, $exp) > 0; $exp *= 10) {
        $a = radix_pass($a, $exp);
    }
    return $a;
}

/** یک پاسِ شمارشی بر اساس رقمِ exp */
function radix_pass(array $a, int $exp): array
{
    $counts = array_fill(0, 10, 0);
    foreach ($a as $v) {
        $counts[intdiv($v, $exp) % 10]++;
    }
    for ($i = 1; $i < 10; $i++) { // جمع تجمعی برای یافتن جای نهایی
        $counts[$i] += $counts[$i - 1];
    }
    $out = array_fill(0, count($a), 0);
    for ($i = count($a) - 1; $i >= 0; $i--) { // از آخر تا پایدار بماند
        $digit = intdiv($a[$i], $exp) % 10;
        $out[--$counts[$digit]] = $a[$i];
    }
    return $out;
}
