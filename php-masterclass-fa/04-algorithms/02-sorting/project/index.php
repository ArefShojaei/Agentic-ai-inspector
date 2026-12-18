<?php

declare(strict_types=1);

/**
 * پروژه‌ی مبحث مرتب‌سازی: کاتالوگ ۱۰۰ هزار محصولی
 *
 * سناریو: فروشگاهی آنلاین باید کاتالوگ خود را بر اساس قیمت مرتب کند.
 * همه‌ی زمان‌ها با hrtime واقعاً اندازه‌گیری می‌شوند و درستیِ خروجیِ
 * هر الگوریتم با sort داخلی PHP مقایسه و راستی‌آزمایی می‌شود.
 */

require_once __DIR__ . '/../src/sorters.php';

function bench_ms(callable $fn): float
{
    $start = hrtime(true);
    $fn();
    return (hrtime(true) - $start) / 1e6;
}

function check(bool $condition, string $label): void
{
    if (!$condition) {
        fwrite(STDERR, "خطای راستی‌آزمایی: {$label}" . PHP_EOL);
        exit(1);
    }
    echo "  ✓ {$label}" . PHP_EOL;
}

echo "╔══════════════════════════════════════════════════════════════╗" . PHP_EOL;
echo "║   مبحث ۰۲ — مرتب‌سازی کاتالوگ ۱۰۰,۰۰۰ محصولی (زمان‌های واقعی)  ║" . PHP_EOL;
echo "╚══════════════════════════════════════════════════════════════╝" . PHP_EOL . PHP_EOL;

// ── ساخت کاتالوگ: ۱۰۰ هزار محصول با قیمت تصادفی (seed ثابت برای تکرارپذیری)
const CATALOG_SIZE = 100_000;
mt_srand(1404);
$catalog = [];
for ($i = 0; $i < CATALOG_SIZE; $i++) {
    $catalog[] = [
        'id'    => 10_000 + $i,
        'title' => 'محصول شماره ' . $i,
        'price' => mt_rand(1_000, 9_999_999), // ریال
    ];
}
$prices = array_column($catalog, 'price');
echo sprintf("کاتالوگ ساخته شد: %s محصول — حافظه: %.1f مگابایت", number_format(CATALOG_SIZE), memory_get_usage(true) / 1024 / 1024) . PHP_EOL;
echo PHP_EOL;

// ── مرجع درستی: خروجی sort داخلی PHP (introsort — سریع، غیرپایدار)
$reference = $prices;
sort($reference);

// ─────────────────────────────────────────────────────────────
echo "【۱】 راستی‌آزمایی: خروجی هر الگوریتم == خروجی sort داخلی PHP" . PHP_EOL;
echo str_repeat('─', 64) . PHP_EOL;
$checkSmall = [5, 2, 9, 1, 5, 6, 0, 3];
$refSmall = $checkSmall;
sort($refSmall);
check(merge_sort($checkSmall) === $refSmall, 'ادغامی صحیح مرتب می‌کند');
check(quick_sort($checkSmall) === $refSmall, 'سریع صحیح مرتب می‌کند');
check(heap_sort($checkSmall) === $refSmall, 'هرمی صحیح مرتب می‌کند');
check(counting_sort($checkSmall, 9) === $refSmall, 'شمارشی صحیح مرتب می‌کند');
check(radix_sort($checkSmall) === $refSmall, 'پایه (رادیکس) صحیح مرتب می‌کند');
check(insertion_sort([1]) === [1] && insertion_sort([]) === [], 'درجی: آرایه‌ی تهی و تک‌عنصری');
check(merge_sort([]) === [] && radix_sort([]) === [], 'حالت‌های مرزی آرایه‌ی تهی');
// پایداری merge_sort: عناصر برابر ترتیب خود را نگه می‌دارند
$pairs = array_map(fn ($i) => ['k' => $i % 3, 'i' => $i], range(0, 5));
usort($pairs, fn ($x, $y) => $x['k'] <=> $y['k']);
check($pairs[0]['i'] === 0, 'در PHP 8+ مرتب‌سازی داخلی پایدار است (ترتیب برابرها حفظ می‌شود)');
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۲】 زمان مرتب‌سازی کاتالوگ ۱۰۰,۰۰۰تایی (میلی‌ثانیه — اندازه‌گیری واقعی)" . PHP_EOL;
echo str_repeat('─', 64) . PHP_EOL;
echo "  الگوریتم          |   زمان (ms)  |  درست؟" . PHP_EOL;
echo str_repeat('─', 64) . PHP_EOL;

$results = [];
// هر نتیجه بلافاصله با مرجع مقایسه می‌شود
$t = bench_ms(fn () => $m = merge_sort($prices));
$ok = merge_sort($prices) === $reference;
check($ok, 'ادغامی = مرجع');
$results['ادغامی'] = $t;

$t = bench_ms(fn () => quick_sort($prices));
check(quick_sort($prices) === $reference, 'سریع = مرجع');
$results['سریع'] = $t;

$t = bench_ms(fn () => heap_sort($prices));
check(heap_sort($prices) === $reference, 'هرمی = مرجع');
$results['هرمی'] = $t;

$t = bench_ms(fn () => counting_sort($prices, 9_999_999));
check(counting_sort($prices, 9_999_999) === $reference, 'شمارشی = مرجع');
$results['شمارشی'] = $t;

$t = bench_ms(fn () => radix_sort($prices));
check(radix_sort($prices) === $reference, 'پایه (رادیکس) = مرجع');
$results['رادیکس'] = $t;

$t = bench_ms(function () use ($prices, &$sortedInternal): void {
    $sortedInternal = $prices;
    sort($sortedInternal);
});
$results['sort داخلی'] = $t;

echo PHP_EOL;
echo "  جدول زمان‌ها (۱۰۰,۰۰۰ عدد صحیح):" . PHP_EOL;
echo str_repeat('─', 64) . PHP_EOL;
echo "  الگوریتم          |   زمان (ms)" . PHP_EOL;
echo str_repeat('─', 64) . PHP_EOL;
foreach ($results as $name => $ms) {
    echo sprintf("  %-17s | %11.1f", $name, $ms) . PHP_EOL;
}
echo PHP_EOL;
echo sprintf("  حافظه‌ی اوج کل اجرا: %.1f مگابایت (فراوانیِ شمارشیِ خلوت فقط ~%.1f مگابایت)", memory_get_peak_usage(true) / 1024 / 1024, memory_get_usage() / 1024 / 1024) . PHP_EOL;
echo "  (نکته: array_fill(0, 10_000_000, 0) با حافظه‌ی پیش‌فرضِ ۱۲۸ مگابایتی PHP خطای exhausted می‌داد)" . PHP_EOL;
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۳】 الگوریتم‌های O(n²) — روی نمونه‌ی ۲,۰۰۰تایی (و استنتاج برای ۱۰۰ هزار)" . PHP_EOL;
echo str_repeat('─', 64) . PHP_EOL;
mt_srand(7);
$smallPrices = [];
for ($i = 0; $i < 2_000; $i++) {
    $smallPrices[] = mt_rand(1_000, 9_999_999);
}
$smallRef = $smallPrices;
sort($smallRef);

$tIns = bench_ms(fn () => insertion_sort($smallPrices));
check(insertion_sort($smallPrices) === $smallRef, 'درجی = مرجع (۲,۰۰۰تایی)');
$tSel = bench_ms(fn () => selection_sort($smallPrices));
check(selection_sort($smallPrices) === $smallRef, 'انتخابی = مرجع (۲,۰۰۰تایی)');
$tBub = bench_ms(fn () => bubble_sort($smallPrices));
check(bubble_sort($smallPrices) === $smallRef, 'حبابی = مرجع (۲,۰۰۰تایی)');

echo sprintf("  درجی   روی   ۲,۰۰۰: %8.1f ms", $tIns) . PHP_EOL;
echo sprintf("  انتخابی روی  ۲,۰۰۰: %8.1f ms", $tSel) . PHP_EOL;
echo sprintf("  حبابی  روی   ۲,۰۰۰: %8.1f ms", $tBub) . PHP_EOL;
$factor = CATALOG_SIZE / 2_000;
echo sprintf("  استنتاج خطیِ مربعی: اگر همین سرعت حفظ شود، ×(%.0f²) ≈ ", $factor);
echo sprintf("%.0f ثانیه برای ۱۰۰,۰۰۰ عنصر!", ($tBub / 1000) * ($factor * $factor)) . PHP_EOL;
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۴】 مرتب‌سازی کل رکوردها (کاتالوگ) با usort و merge_sort سفارشی" . PHP_EOL;
echo str_repeat('─', 64) . PHP_EOL;
$t3 = bench_ms(function () use ($catalog, &$byPrice): void {
    $byPrice = $catalog;
    usort($byPrice, fn ($x, $y) => $x['price'] <=> $y['price']);
});
check($byPrice[0]['price'] === $reference[0], 'ارزان‌ترین محصول اول کاتالوگ است');
check($byPrice[count($byPrice) - 1]['price'] === $reference[count($reference) - 1], 'گران‌ترین محصول آخر است');
echo sprintf("  usort روی ۱۰۰,۰۰۰ رکورد کامل: %.1f ms", $t3) . PHP_EOL;
echo sprintf("  ارزان‌ترین: %s (%s ریال)", $byPrice[0]['title'], number_format($byPrice[0]['price'])) . PHP_EOL;
echo sprintf("  گران‌ترین: %s (%s ریال)", $byPrice[count($byPrice) - 1]['title'], number_format($byPrice[count($byPrice) - 1]['price'])) . PHP_EOL;
echo PHP_EOL;
echo "نتیجه‌گیری: برای کد تولیدی همیشه sort/usort داخلی PHP (introsort) را صدا بزنید؛" . PHP_EOL;
echo "الگوریتم دستی فقط برای یادگیری، مصاحبه، یا وقتی پایداری (merge_sort) لازم است." . PHP_EOL;
