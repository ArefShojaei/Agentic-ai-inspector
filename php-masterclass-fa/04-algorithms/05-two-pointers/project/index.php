<?php

declare(strict_types=1);

/**
 * پروژه‌ی مبحث دو-اشاره‌گر: تحلیل تراکنش‌های بانکی
 * ۱) یافتن جفت تراکنش با جمع مشخص (شکار تقلب)
 * ۲) بزرگ‌ترین برداشت متوالی (کادانه)
 * ۳) طولانی‌ترین بازه‌ی بدون تراکنشِ تکراری نوع (پنجره‌ی لغزان)
 */

require_once __DIR__ . '/../src/two_pointers.php';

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
echo "║   مبحث ۰۵ — دو-اشاره‌گر: تحلیل تراکنش‌های بانکی                ║" . PHP_EOL;
echo "╚══════════════════════════════════════════════════════════════╝" . PHP_EOL . PHP_EOL;

// ── دفتر تراکنش‌ها: [تاریخ، نوع، مبلغ] — برداشت‌ها منفی‌اند
$ledger = [
    ['1404-01-02', 'برداشت', -1_500_000],
    ['1404-01-03', 'واریز', +9_000_000],
    ['1404-01-05', 'برداشت', -2_200_000],
    ['1404-01-05', 'برداشت', -800_000],
    ['1404-01-08', 'واریز', +12_000_000],
    ['1404-01-09', 'برداشت', -4_500_000],
    ['1404-01-10', 'برداشت', -3_100_000],
    ['1404-01-11', 'برداشت', -900_000],
    ['1404-01-12', 'واریز', +6_500_000],
    ['1404-01-15', 'برداشت', -2_000_000],
    ['1404-01-16', 'برداشت', -1_400_000],
];

// ─────────────────────────────────────────────────────────────
echo "【۱】 جفت تراکنش با جمع مشخص (کشف انتقال هماهنگ)" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$amounts = array_column($ledger, 2);
sort($amounts);
$target = 10_000_000;
$pair = pair_with_sum($amounts, $target);
check($pair !== null, "جفتی با جمع $target پیدا شد");
check($amounts[$pair[0]] + $amounts[$pair[1]] === $target, 'جمعِ جفت پیدا شده درست است');
echo sprintf("  تراکنش‌ها: %s و %s ریال (جمع = %s)", number_format($amounts[$pair[0]]), number_format($amounts[$pair[1]]), number_format($target)) . PHP_EOL;
// مقایسه‌ی واقعی با جستجوی دوبار-حلقه‌ای O(n²)
$tTwo = bench_ms(fn () => pair_with_sum($amounts, $target));
$found = null;
$tNested = bench_ms(function () use ($amounts, $target, &$found): void {
    $n = count($amounts);
    for ($i = 0; $i < $n && $found === null; $i++) {
        for ($j = $i + 1; $j < $n; $j++) {
            if ($amounts[$i] + $amounts[$j] === $target) {
                $found = [$i, $j];
                break;
            }
        }
    }
});
echo sprintf("  دو-اشاره‌گر: %.4f ms | دوبار-حلقه‌ای: %.4f ms (روی %d تراکنش)", $tTwo, $tNested, count($amounts)) . PHP_EOL;
echo "  نکته: با ۱۰۰هزار تراکنش همین اختلاف به میلیون‌ها برابر می‌رسد." . PHP_EOL . PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۲】 بزرگ‌ترین برداشتِ متوالی (کادانه روی برداشت‌ها)" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
// فقط برداشت‌ها (به قدر مطلق) — واریزها زنجیره را می‌شکنند
$withdrawals = [];
$dayLabels = [];
foreach ($ledger as $row) {
    if ($row[1] === 'برداشت') {
        $withdrawals[] = -$row[2];
        $dayLabels[] = $row[0];
    }
}
[$max, $s, $e] = kadane($withdrawals);
$bruteMax = PHP_INT_MIN;
$ns = count($withdrawals);
for ($i = 0; $i < $ns; $i++) {
    $sum = 0;
    for ($j = $i; $j < $ns; $j++) {
        $sum += $withdrawals[$j];
        if ($sum > $bruteMax) {
            $bruteMax = $sum;
        }
    }
}
check($max === $bruteMax, "کادانه همان نتیجه‌ی brute force را می‌دهد ($max ریال)");
echo sprintf("  بزرگ‌ترین برداشت متوالی: %s ریال از %s تا %s", number_format($max), $dayLabels[$s], $dayLabels[$e]) . PHP_EOL;
$tKadane = bench_ms(fn () => kadane($withdrawals));
echo sprintf("  کادانه: %.4f ms (یک گذر) — brute force دو-حلقه‌ای همین کار روی ۱۰۰هزار عنصر چند ثانیه می‌خواهد", $tKadane) . PHP_EOL . PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۳】 حذف تکراری از آرایه‌ی مرتب + پنجره‌ی لغزان" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$ids = [101, 101, 101, 205, 205, 310, 310, 310, 412];
$dedup = remove_duplicates_sorted($ids);
check($dedup === [101, 205, 310, 412], 'تکراری‌ها با دو-اشاره‌گر حذف شدند');
check(array_values(array_unique($ids)) === $dedup, 'نتیجه با array_unique یکی است');
echo "  شناسه‌های یکتا: " . implode('، ', $dedup) . PHP_EOL;
[$sub, $len] = longest_unique_substring('کارخانهکارتوساز');
check($len === 8 && $sub === 'نهکارتوس', 'پنجره‌ی لغزان: «نهکارتوس» (۸ نویسه) طولانی‌ترین زیررشته‌ی بدون تکرار است');
echo sprintf("  طولانی‌ترین زیررشته‌ی بدون تکرار در «کارخانهکارتوساز»: «%s» با طول %d", $sub, $len) . PHP_EOL;
echo PHP_EOL;
echo "جمع‌بندی: دو-اشاره‌گر الگوریتمِ «بهینه‌سازی یک گذر» است؛ هر عنصر حداکثر" . PHP_EOL;
echo "یک‌بار توسط هر اشاره‌گر دیده می‌شود — به همین دلیل O(n) تمام می‌شود." . PHP_EOL;
