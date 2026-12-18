<?php

declare(strict_types=1);

/**
 * پروژه‌ی مبحث برنامه‌نویسی پویا: سه ابزار واقعی
 * ۱) مقایسه‌ی زمانیِ فیبوناچی بدون/با Memoization (اعداد واقعی hrtime)
 * ۲) ابزار دیفِ دو نسخه از یک متن فارسی با LCS (خروجی +/-)
 * ۳) جستجوی فازیِ فارسی با فاصله‌ی لِوِنشتاین + کوله‌پشتی سفر
 */

require_once __DIR__ . '/../src/dynamic_programming.php';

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
echo "║  مبحث ۰۷ — برنامه‌نویسی پویا: دیف متن، جستجوی فازی، بنچمارک  ║" . PHP_EOL;
echo "╚══════════════════════════════════════════════════════════════╝" . PHP_EOL . PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۱】 راستی‌آزمایی درستی الگوریتم‌ها" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
check(fib_naive(10) === 55, 'فیبوناچی خام: fib(10) = 55');
check(fib_memo(50) === 12_586_269_025, 'فیبوناچی با memo: fib(50) = 12,586,269,025');
check(fib_bottom_up(90) === 2_880_067_194_370_816_120, 'فیبوناچی پایین-به-بالا: fib(90) (مرز عدد ۶۴ بیتی)');
check(fib_memo(30) === fib_naive(30), 'هر سه نسخه فیبوناچی یک عدد می‌دهند');

// کوله‌پشتی: مثال کلاسیک سه قلم — جواب بهینه ۲۲۰
$ks = knapsack_01([10, 20, 30], [60, 100, 120], 50);
check($ks['value'] === 220, 'کوله‌پشتی: بیشینه ارزش ۰/۱ = ۲۲۰');
check($ks['items'] === [1, 2], 'کوله‌پشتی: اقلام انتخاب‌شده = کیسه‌خواب + ست ظرف');
check(knapsack_01([5], [10], 4) === ['value' => 0, 'items' => []], 'کوله‌پشتی: قلم سنگین‌تر از ظرفیت برده نمی‌شود');

// LCS روی کاراکترهای فارسی
check(lcs_length(mb_str_split('الگوریتم'), mb_str_split('ریتم‌نویسی')) === 4, 'LCS «الگوریتم» و «ریتم‌نویسی» = ۴ حرف (ریتم)');
check(implode('', lcs_sequence(mb_str_split('الگوریتم'), mb_str_split('ریتم‌نویسی'))) === 'ریتم', 'بازسازی LCS = «ریتم»');

// فاصله‌ی ویرایش: مقایسه با تابع داخلی PHP روی نمونه‌های ASCII
foreach ([['kitten', 'sitting'], ['flaw', 'lawn'], ['', 'abc'], ['same', 'same']] as [$x, $y]) {
    check(levenshtein_distance($x, $y) === levenshtein($x, $y), "لِوِنشتاین دستی == تابع داخلی («{$x}» ← «{$y}»)");
}
check(levenshtein_distance('کتاب', 'کتابخانه') === 4, 'لِوِنشتاین فارسی: «کتاب» ← «کتابخانه» = ۴ درج (حرف‌های «خانه»)');
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۲】 چرا Memoization؟ زمان واقعی سه نسخه‌ی فیبوناچی روی n = 30" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$tNaive = bench_ms(fn () => fib_naive(30));
$tMemo = bench_ms(fn () => fib_memo(30));
$tTable = bench_ms(fn () => fib_bottom_up(30));
echo sprintf("  بازگشتی خام (بدون memo)   : %12.2f ms", $tNaive) . PHP_EOL;
echo sprintf("  بالا-به-پایین (memo)     : %12.4f ms", $tMemo) . PHP_EOL;
echo sprintf("  پایین-به-بالا (جدول)     : %12.4f ms", $tTable) . PHP_EOL;
check($tNaive > $tMemo * 10, 'بدون memo حداقل ۱۰ برابر کندتر است (در عمل هزاران برابر)');
echo sprintf("  برتری: نسخه‌ی خام %.0f برابر کندتر از memo بود", $tNaive / max($tMemo, 1e-9)) . PHP_EOL;
// memo حتی برای n بزرگ هم خطی است
$tMemo90 = bench_ms(fn () => fib_memo(90));
echo sprintf("  fib_memo(90) تنها: %.4f ms — n سه برابر شد، زمان نه!", $tMemo90) . PHP_EOL;
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۳】 ابزار دیف: مقایسه‌ی دو نسخه از یک مقاله (LCS خط‌به‌خط)" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$oldDraft = [
    'برنامه‌نویسی چیست؟',
    'زبان PHP برای وب ساخته شده است.',
    'آرایه‌ها در PHP قدرتمندند.',
    'جمع‌بندی: تمرین کنید.',
];
$newDraft = [
    'برنامه‌نویسی چیست؟',
    'زبان PHP برای وب ساخته شده است.',
    'PHP 8 سرعت را دوچندان کرد.',
    'آرایه‌ها در PHP قدرتمندند.',
    'جمع‌بندی: هر روز تمرین کنید.',
];
$ops = diff_lines($oldDraft, $newDraft);
$opsSequence = array_column($ops, 'op');
check($opsSequence === [' ', ' ', '+', ' ', '-', '+'], 'خروجی دیف دقیقاً = [خارج، خارج، درج، خارج، حذف، درج]');
check(lcs_length($oldDraft, $newDraft) === 3, 'سه خط مشترک بین دو نسخه وجود دارد');

echo "  نسخه‌ی قدیم:" . PHP_EOL;
foreach ($oldDraft as $l) {
    echo "    | {$l}" . PHP_EOL;
}
echo "  نسخه‌ی جدید:" . PHP_EOL;
foreach ($newDraft as $l) {
    echo "    | {$l}" . PHP_EOL;
}
echo "  دیف نهایی (خط مشترک بدون علامت):" . PHP_EOL;
foreach ($ops as $op) {
    echo sprintf('    %s %s', $op['op'], $op['line']) . PHP_EOL;
}

// دیف روی متن بزرگ‌تر: ۴۰۰ خط با اشتراک ~۷۵ درصد — زمان و حافظه‌ی واقعی
mt_srand(11);
$bigOld = [];
for ($i = 0; $i < 400; $i++) {
    $bigOld[] = "خط شماره {$i} از فایل پیکربندی تولیدی";
}
$bigNew = [];
foreach ($bigOld as $i => $line) {
    if (mt_rand(1, 4) === 1) {
        $bigNew[] = "خط ویرایش‌شده {$i} در بازبینی کد"; // ۲۵٪ خطوط تغییر کرده
    } else {
        $bigNew[] = $line;
    }
}
$memBefore = memory_get_usage(true);
$tBig = bench_ms(fn () => $bigOps = diff_lines($bigOld, $bigNew));
$bigOps = diff_lines($bigOld, $bigNew);
$memTable = (memory_get_usage(true) - $memBefore) / 1024 / 1024;
$changed = count(array_filter($bigOps, fn ($o) => $o['op'] !== ' '));
echo sprintf("  دیفِ دو متن ۴۰۰ خطی: %.1f ms — جدول LCS حدود %.1f مگابایت حافظه گرفت", $tBig, $memTable) . PHP_EOL;
echo sprintf("  تعداد عملیات دیف (حذف+درج): %d — یعنی حدود %d خط تغییر کرده (هر خطِ تغییر یافته یک حذف + یک درج می‌سازد)", $changed, intdiv($changed, 2)) . PHP_EOL;
check($changed >= 150 && $changed <= 230, 'تعداد عملیات دیف در بازه‌ی مورد انتظار (~۱۹۰ برای ~۹۵ خط تغییر‌یافته)');
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۴】 جستجوی فازی فارسی: نزدیک‌ترین شهر به تایپ غلط کاربر" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$cities = ['تهران', 'اصفهان', 'شیراز', 'مشهد', 'کرمان', 'رشت', 'ساری', 'سمنان', 'یزد'];

/** نزدیک‌ترین گزینه‌های دیکشنری به واژه‌ی کاربر، مرتب بر اساس فاصله‌ی ویرایش */
function fuzzy_rank(string $query, array $dictionary, int $top = 3): array
{
    $scored = array_map(
        fn (string $word) => ['word' => $word, 'distance' => levenshtein_distance($query, $word)],
        $dictionary
    );
    usort($scored, fn ($x, $y) => $x['distance'] <=> $y['distance']);
    return array_slice($scored, 0, $top);
}

foreach (['طهران', 'شيراز', 'اصهان'] as $typo) {
    $ranked = fuzzy_rank($typo, $cities);
    $best = $ranked[0];
    echo sprintf("  جستجوی «%s» ← نزدیک‌ترین: «%s» (فاصله %d)", $typo, $best['word'], $best['distance']) . PHP_EOL;
    foreach ($ranked as $r) {
        echo sprintf("      %-8s فاصله: %d", $r['word'], $r['distance']) . PHP_EOL;
    }
}
check(fuzzy_rank('طهران', $cities)[0] === ['word' => 'تهران', 'distance' => 1], 'فازی: «طهران» → «تهران» با فاصله ۱');
check(fuzzy_rank('شيراز', $cities)[0] === ['word' => 'شیراز', 'distance' => 1], 'فازی: «شيراز» (ی عربی) → «شیراز» با فاصله ۱');
check(fuzzy_rank('اصهان', $cities)[0] === ['word' => 'اصفهان', 'distance' => 1], 'فازی: «اصهان» → «اصفهان» با فاصله ۱');
check(levenshtein_distance('محمد', 'محمّد') === 1, 'فاصله «محمد» و «محمّد» (تشدید) = ۱');
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۵】 کوله‌پشتی ۰/۱: انتخاب وسایل سفر با ظرفیت وزن محدود" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$tripItems = [
    ['name' => 'چادر دو‌نفره', 'weight' => 10, 'value' => 60],
    ['name' => 'کیسه‌خواب', 'weight' => 20, 'value' => 100],
    ['name' => 'ست ظرف آشپزی', 'weight' => 30, 'value' => 120],
];
$capacity = 50;
echo "  اقلام موجود (ظرفیت کوله: ۵۰):" . PHP_EOL;
foreach ($tripItems as $it) {
    echo sprintf("    %-14s وزن %d — ارزش %d", $it['name'], $it['weight'], $it['value']) . PHP_EOL;
}
$result = knapsack_01(
    array_column($tripItems, 'weight'),
    array_column($tripItems, 'value'),
    $capacity
);
foreach ($result['items'] as $idx) {
    echo sprintf("  ✓ انتخاب شد: %s (وزن %d، ارزش %d)", $tripItems[$idx]['name'], $tripItems[$idx]['weight'], $tripItems[$idx]['value']) . PHP_EOL;
}
$totalWeight = array_sum(array_map(fn (int $i): int => $tripItems[$i]['weight'], $result['items']));
check($result['value'] === 220, 'بیشترین ارزش ممکن = ۲۲۰ (حل دقیق، نه حریصانه)');
check($totalWeight <= $capacity, "وزن کل انتخاب‌شده ({$totalWeight}) از ظرفیت ({$capacity}) بیشتر نشد");
echo sprintf("  وزن کل: %d از %d — ارزش کل: %d", $totalWeight, $capacity, $result['value']) . PHP_EOL;
echo PHP_EOL;
echo "نتیجه: برنامه‌نویسی پویا جای «حساب‌کردن دوباره» را با «یادآوری» عوض می‌کند؛" . PHP_EOL;
echo "هر وقت بازگشتی دیدید که زیرمسئله‌های تکراری دارد، اول یک memo بگذارید، بعد به جدول فکر کنید." . PHP_EOL;
