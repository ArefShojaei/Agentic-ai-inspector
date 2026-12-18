<?php

declare(strict_types=1);

/**
 * پروژه‌ی مبحث جستجو: جستجوی سریع قیمت در فهرست ۱ میلیون‌تاییِ مرتب
 *
 * سناریو: سرویس مقایسه‌ی قیمت باید برای هر درخواستِ کاربر، قیمت یک کالا را
 * در آرایه‌ی مرتبِ یک‌میلیونی پیدا کند. خطی یا دوجمله‌ای؟ همه اعداد واقعی‌اند.
 */

require_once __DIR__ . '/../src/searching.php';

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
echo "║   مبحث ۰۳ — جستجوی قیمت در ۱,۰۰۰,۰۰۰ قیمت مرتب (زمان‌های واقعی) ║" . PHP_EOL;
echo "╚══════════════════════════════════════════════════════════════╝" . PHP_EOL . PHP_EOL;

// ── آرایه‌ی مرتبِ یک‌میلیونی از قیمت‌ها (گام ۲ تا ۲,۰۰۰,۰۰۰ — همه زوج)
$prices = range(2, 2_000_000, 2);
echo sprintf("تعداد قیمت‌ها: %s — حافظه: %.1f مگابایت", number_format(count($prices)), memory_get_usage(true) / 1024 / 1024) . PHP_EOL;
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۱】 راستی‌آزمایی درستی همه‌ی الگوریتم‌ها" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$probe = [3, 7, 9, 13, 20, 27, 31, 45, 60, 99];
foreach (array_keys($probe) as $i) { // اندیس‌ها: 0..9
    $target = $probe[$i];
    check(binary_search($probe, $target) === $i, "دوجمله‌ای: $target در اندیس $i");
}
check(binary_search($probe, 8) === null, 'دوجمله‌ای: مقدار غایب → null');
check(linear_search($probe, 31) === 6, 'خطی: ۳۱ در اندیس ۶');
check(jump_search($probe, 13) === 3, 'پرشی: ۱۳ در اندیس ۳');
check(exponential_search($probe, 60) === 8, 'نمایی: ۶۰ در اندیس ۸');
$rotated = [31, 45, 52, 7, 12, 19];
check(rotated_binary_search($rotated, 7) === 3, 'آرایه‌ی چرخشی: ۷ پیدا شد');
check(rotated_binary_search($rotated, 52) === 2, 'آرایه‌ی چرخشی: ۵۲ پیدا شد');
check(rotated_binary_search($rotated, 100) === null, 'آرایه‌ی چرخشی: مقدار غایب → null');
check(binary_search([], 5) === null && linear_search([], 5) === null, 'آرایه‌ی تهی → null');
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۲】 جستجوی خطی: بدترین حالت (هدف غایب → پیمایش کامل ۱ میلیون)" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$missing = 2_000_001;
$runs = 5;
$total = 0.0;
for ($i = 0; $i < $runs; $i++) {
    $total += bench_ms(fn () => linear_search($prices, $missing));
}
$tLinearWorst = $total / $runs;
echo sprintf("  میانگین %d اجرا: %.2f میلی‌ثانیه برای هر جستجو", $runs, $tLinearWorst) . PHP_EOL;
echo PHP_EOL;

echo "【۳】 جستجوی خطی: حالت میانگین (هدف تصادفیِ موجود)" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
mt_srand(21);
$total = 0.0;
$runs = 10;
for ($i = 0; $i < $runs; $i++) {
    $target = $prices[mt_rand(0, count($prices) - 1)];
    $total += bench_ms(fn () => linear_search($prices, $target));
}
$tLinearAvg = $total / $runs;
echo sprintf("  میانگین %d اجرا: %.2f میلی‌ثانیه برای هر جستجو", $runs, $tLinearAvg) . PHP_EOL;
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۴】 جستجوی دوجمله‌ای: ۱,۰۰۰ جستجوی متوالی" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
mt_srand(33);
$targets = [];
for ($i = 0; $i < 1000; $i++) {
    $targets[] = $prices[mt_rand(0, count($prices) - 1)];
}
$total = 0.0;
foreach ($targets as $target) {
    $total += bench_ms(fn () => binary_search($prices, $target));
}
$tBinary = $total / 1000;
echo sprintf("  مجموع ۱,۰۰۰ جستجو: %.2f ms → میانگین هر جستجو: %.4f ms (≈ %d میکروثانیه)", $total, $tBinary, (int) ($tBinary * 1000)) . PHP_EOL;
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۵】 پرشی و نمایی روی همان آرایه (میانگین ۱۰۰ جستجو)" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$total = 0.0;
foreach (array_slice($targets, 0, 100) as $target) {
    $total += bench_ms(fn () => jump_search($prices, $target));
}
$tJump = $total / 100;
$total = 0.0;
foreach (array_slice($targets, 0, 100) as $target) {
    $total += bench_ms(fn () => exponential_search($prices, $target));
}
$tExpo = $total / 100;
echo sprintf("  پرشی   — میانگین هر جستجو: %.4f ms", $tJump) . PHP_EOL;
echo sprintf("  نمایی   — میانگین هر جستجو: %.4f ms", $tExpo) . PHP_EOL;
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۶】 جدول نهایی — همه اعداد همین اجرا از این ماشین" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
echo "  الگوریتم      | پیچیدگی    |  زمان هر جستجو (ms)" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
echo sprintf("  خطی (بدترین) | O(n)       | %14.2f", $tLinearWorst) . PHP_EOL;
echo sprintf("  خطی (میانگین)| O(n)       | %14.2f", $tLinearAvg) . PHP_EOL;
echo sprintf("  دوجمله‌ای     | O(log n)   | %14.4f", $tBinary) . PHP_EOL;
echo sprintf("  پرشی         | O(√n)      | %14.4f", $tJump) . PHP_EOL;
echo sprintf("  نمایی        | O(log n)   | %14.4f", $tExpo) . PHP_EOL;
echo sprintf("  برتری دوجمله‌ای بر خطیِ بدترین حالت: %.0f برابر", $tLinearWorst / max($tBinary, 1e-6)) . PHP_EOL;
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۷】 آرایه‌ی چرخشی: قیمت‌ها بعد از جابه‌جایی فصلیِ کاتالوگ" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$k = 250_000; // چرخش به اندازه‌ی ۲۵۰,۰۰۰ خانه
$rot = [...array_slice($prices, $k), ...array_slice($prices, 0, $k)];
$queries = [$prices[500_000], $prices[999_999], $prices[0]];
foreach ($queries as $q) {
    $t = bench_ms(fn () => $idx = rotated_binary_search($rot, $q));
    $idx = rotated_binary_search($rot, $q);
    check($rot[$idx] === $q, "چرخشی: قیمت {$q} در اندیس {$idx} پیدا شد");
}
$t = bench_ms(fn () => rotated_binary_search($rot, $queries[0]));
echo sprintf("  زمان هر جستجوی چرخشی: %.4f ms (حتی با چرخش، O(log n) ماند)", $t) . PHP_EOL;
echo PHP_EOL;
echo "نتیجه: روی داده‌ی مرتب، جستجوی دوجمله‌ای ارزان‌ترین ابزار شماست؛" . PHP_EOL;
echo "در PHP روزمره هم in_array فقط روی آرایه‌ی کوچک بی‌درد است (خودش خطی جستجو می‌کند)." . PHP_EOL;
