<?php

declare(strict_types=1);

/**
 * پروژه‌ی مبحث Big-O: بنچمارک واقعی O(n) در برابر O(n²)
 *
 * سناریو: در آرایه‌ای بزرگ از شناسه‌ی سفارش‌ها باید «اولین مقدار تکراری» را
 * پیدا کنیم — یک‌بار با جستجوی دوبار-حلقه‌ای O(n²) و یک‌بار با hash آرایه‌ی PHP O(n).
 * همه‌ی اعدادِ چاپ‌شده با hrtime واقعاً اندازه‌گیری می‌شوند.
 */

require_once __DIR__ . '/../src/big_o_examples.php';

/** اندازه‌گیر زمان بر حسب میلی‌ثانیه */
function bench_ms(callable $fn): float
{
    $start = hrtime(true);
    $fn();
    return (hrtime(true) - $start) / 1e6;
}

/** بررسی درستی ساده: اگر شرط برقرار نبود، برنامه متوقف می‌شود */
function check(bool $condition, string $label): void
{
    if (!$condition) {
        fwrite(STDERR, "خطای راستی‌آزمایی: {$label}" . PHP_EOL);
        exit(1);
    }
    echo "  ✓ {$label}" . PHP_EOL;
}

/** تولید آرایه‌ی نیمه‌تصادفیِ بدون تکرار */
function unique_ints(int $count, int $seed): array
{
    mt_srand($seed);
    $out = [];
    for ($i = 0; $i < $count; $i++) {
        $out[] = $i * 2 + (mt_rand(0, 1)); // با شیبِ کوچک، تقریباً یکتا
    }
    return $out;
}

echo "╔══════════════════════════════════════════════════════════════╗" . PHP_EOL;
echo "║   مبحث ۰۱ — بنچمارک واقعی: O(n) در برابر O(n²)               ║" . PHP_EOL;
echo "╚══════════════════════════════════════════════════════════════╝" . PHP_EOL . PHP_EOL;

// ─────────────────────────────────────────────────────────────
// بخش ۱: راستی‌آزمایی (asserts)
// ─────────────────────────────────────────────────────────────
echo "【۱】 راستی‌آزمایی درستی الگوریتم‌ها" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;

$sample = [4, 17, 23, 9, 17, 31];
check(has_duplicate_nested($sample) === true, 'الگوریتم دوبار-حلقه‌ای تکرار را می‌یابد');
check(has_duplicate_nested([1, 2, 3]) === false, 'آرایه‌ی بدون تکرار → false');
check(first_duplicate_hash($sample) === 17, 'نسخه‌ی hash همان تکرار (۱۷) را می‌یابد');
check(fib_naive(10) === 55, 'fib_naive(10) = 55');
check(count_permutations(range(1, 5)) === 120, 'تعداد جایگشت ۵ عنصر = ۱۲۰ = ۵!');

$small = unique_ints(300, 7);
$small[250] = $small[100]; // تکرار عمدی
$idxLinear = linear_index($small, $small[250]);
check($idxLinear === 100, 'جستجوی خطی اندیس اولین تکرار را می‌یابد');
check(nested_search($small, $small[250]) === $idxLinear, 'جستجوی دوبار-حلقه‌ای همان اندیس را برمی‌گرداند');
echo PHP_EOL;

/** جستجوی خطی ساده O(n) — اولین اندیسی که مقدار هدف را دارد */
function linear_index(array $items, mixed $target): ?int
{
    foreach ($items as $i => $item) {
        if ($item === $target) {
            return $i;
        }
    }
    return null;
}

// ─────────────────────────────────────────────────────────────
// بخش ۲: جدول رشد خطی O(n) — هر بار ورودی دو برابر
// ─────────────────────────────────────────────────────────────
echo "【۲】 رشد زمانِ جستجوی خطی O(n) — هر بار ورودی دو برابر" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
echo "  اندازه‌ی آرایه |  زمان جستجوی خطی (میلی‌ثانیه)" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;

foreach ([25_000, 50_000, 100_000, 200_000] as $size) {
    $arr = unique_ints($size, 42);
    $target = $arr[$size - 1] + 1; // مقداری که نیست → بدترین حالت: پیمایش کل آرایه
    $t = bench_ms(fn () => linear_index($arr, $target));
    echo sprintf("  %-14s | %12.2f ms", number_format($size), $t) . PHP_EOL;
    $mem = memory_get_usage(true) / 1024 / 1024;
}
echo sprintf("  حافظه‌ی کل پردازش پس از ساخت آرایه‌ی ۲۰۰,۰۰۰تایی: %.1f مگابایت", $mem) . PHP_EOL . PHP_EOL;

// ─────────────────────────────────────────────────────────────
// بخش ۳: جدول رشد درجه‌دو O(n²) — همان دو برابر کردن!
// ─────────────────────────────────────────────────────────────
echo "【۳】 رشد زمانِ جستجوی دوبار-حلقه‌ای O(n²) — دقت کنید:" . PHP_EOL;
echo "     ورودی فقط ۲ برابر می‌شود، زمان ~۴ برابر!" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
echo "  اندازه‌ی آرایه |  زمان جستجوی دوبار-حلقه‌ای (میلی‌ثانیه)" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;

foreach ([1_000, 1_500, 2_000, 2_500] as $size) {
    $arr = unique_ints($size, 7);
    $target = $arr[$size - 1] + 1; // نبودِ هدف → واقعی‌ترین بدترین حالت: n×n
    $t = bench_ms(fn () => nested_search($arr, $target));
    echo sprintf("  %-14s | %12.2f ms", number_format($size), $t) . PHP_EOL;
}
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
// بخش ۴: مقایسه‌ی مستقیم — n² روی ورودی ۸۰ برابر کوچک‌تر!
// ─────────────────────────────────────────────────────────────
echo "【۴】 مقایسه‌ی مستقیم روی یک مساله‌ی مشترک: یافتن اولین مقدار تکراری" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;

$big = unique_ints(200_000, 99);
$big[150_000] = $big[3]; // تکرار عمدی
$target = $big[3];

$tHash = bench_ms(fn () => $r1 = first_duplicate_hash($big));
$tNested = bench_ms(fn () => $r2 = has_duplicate_nested($big)); // نگاه به کل آرایه

// نسخه‌ی دوبار-حلقه‌ای برای ۲۰۰هزار عنصر ناتمام می‌ماند؛
// برای مقایسه‌ی منصفانه فقط تا عنصرِ تکرار را با همان الگو می‌سنجیم:
$medium = array_slice($big, 0, 2_500);
$medium[2_499] = $medium[10];
$tMediumNested = bench_ms(fn () => $r3 = has_duplicate_nested($medium));
$tMediumHash = bench_ms(fn () => $r4 = first_duplicate_hash($medium));

echo sprintf("  جستجوی hash (یک گذر O(n))      روی ۲۰۰,۰۰۰ عنصر: %8.2f ms", $tHash) . PHP_EOL;
echo sprintf("  جستجوی دوبار-حلقه‌ای O(n²)      روی   2,500 عنصر: %8.2f ms", $tMediumNested) . PHP_EOL;
echo sprintf("  جستجوی hash (یک گذر O(n))      روی   2,500 عنصر: %8.2f ms", $tMediumHash) . PHP_EOL;
echo PHP_EOL;
echo "  ⚠ نکته: نسخه‌ی دوبار-حلقه‌ای روی ورودیِ ۸۰ برابر کوچک‌تر،" . PHP_EOL;
echo "    باز هم چند برابر کندتر است؛ روی ۲۰۰هزار عنصر عملاً بی‌فایده می‌شود." . PHP_EOL . PHP_EOL;

// ─────────────────────────────────────────────────────────────
// بخش ۵: تحلیل کد واقعی PHP — درج در آرایه
// ─────────────────────────────────────────────────────────────
echo "【۵】 تحلیل کد واقعی PHP: الحاق O(1) در برابر array_unshift O(n)" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;

$n = 50_000;
mt_srand(11);

// الحاق به انتها: O(1) سرِ هر عنصر
$t1 = bench_ms(function () use ($n): void {
    $a = [];
    for ($i = 0; $i < $n; $i++) {
        $a[] = $i;
    }
});

// درج در ابتدا با array_unshift: هر بار کل آرایه یک خانه شیفت می‌شود → O(n) در هر درج
$t2 = bench_ms(function () use ($n): void {
    $b = [];
    for ($i = 0; $i < $n; $i++) {
        array_unshift($b, $i);
    }
});

echo sprintf("  ساخت آرایه‌ی %sتایی با \$a[]          : %8.2f ms", number_format($n), $t1) . PHP_EOL;
echo sprintf("  ساخت آرایه‌ی %sتایی با array_unshift : %8.2f ms", number_format($n), $t2) . PHP_EOL;
echo sprintf("  اختلاف: array_unshift %.1f برابر کندتر است (توجیه: O(n²) در برابر O(n))", $t2 / max($t1, 0.001)) . PHP_EOL;
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
// جمع‌بندی
// ─────────────────────────────────────────────────────────────
echo "خلاصه: Big-O ابزارِ «پیش‌بینی رفتار زمان اجرا» است، نه عددِ مطلق." . PHP_EOL;
echo "قاعده‌ی سرانگشتی: اگر حلقه‌ی داخلی دارید که اندازه‌ش به n وابسته است،" . PHP_EOL;
echo "قبل از نوشتنِ کد، یک‌بار در ذهنتان n را ۱۰ برابر کنید و ببینید چه می‌شود." . PHP_EOL;
