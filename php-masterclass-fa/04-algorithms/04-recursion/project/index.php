<?php

declare(strict_types=1);

/**
 * پروژه‌ی مبحث بازگشت: پیمایش درخت پوشه + برج هانوی + تحلیل عمق استک
 * درختِ پوشه در حافظه ساخته می‌شود (نه روی دیسک) تا خروجی تکرارپذیر باشد.
 */

require_once __DIR__ . '/../src/recursion.php';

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
echo "║   مبحث ۰۴ — بازگشت: درخت پوشه، هانوی، عمق استک و حافظه        ║" . PHP_EOL;
echo "╚══════════════════════════════════════════════════════════════╝" . PHP_EOL . PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۱】 پیمایش درخت پوشه‌ی ساخته‌شده در حافظه" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;

$tree = [
    'name' => 'پروژه-فروشگاه', 'size' => 0,
    'children' => [
        ['name' => 'src', 'size' => 0, 'children' => [
            ['name' => 'Controller.php', 'size' => 4_200],
            ['name' => 'Model.php', 'size' => 3_100],
            ['name' => 'services', 'size' => 0, 'children' => [
                ['name' => 'Payment.php', 'size' => 7_800],
                ['name' => 'Sms.php', 'size' => 1_500],
            ]],
        ]],
        ['name' => 'public', 'size' => 0, 'children' => [
            ['name' => 'index.php', 'size' => 900],
            ['name' => 'style.css', 'size' => 2_400],
        ]],
        ['name' => 'composer.json', 'size' => 700],
        ['name' => 'README.md', 'size' => 1_200],
    ],
];

echo "پیمایش بازگشتی:" . PHP_EOL;
$linesRecursive = [];
tree_walk_recursive($tree, 0, function (string $name, int $depth) use (&$linesRecursive): void {
    $line = str_repeat('  ', $depth) . '- ' . $name;
    $linesRecursive[] = $line;
    echo $line . PHP_EOL;
});
echo PHP_EOL;
$linesIterative = [];
tree_walk_iterative($tree, function (string $name, int $depth) use (&$linesIterative): void {
    $linesIterative[] = str_repeat('  ', $depth) . '- ' . $name;
});
check($linesRecursive === $linesIterative, 'نسخه‌ی استک صریح دقیقاً همان خروجی بازگشتی را می‌دهد');
check(tree_sum($tree) === 21_800, 'مجموع حجم فایل‌های درخت = 21,800 بایت');
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۲】 برج‌های هانوی — رشد نمایی 2ⁿ - 1" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
echo "  n=3 (سه حرکتِ اول از " . ((2 ** 3) - 1) . " حرکت):" . PHP_EOL;
$shown = 0;
$count = hanoi(3, 'الف', 'ج', 'ب', function (int $disk, string $from, string $to) use (&$shown): void {
    if ($shown++ < 3) {
        echo "    دیسک $disk: میله‌ی $from → میله‌ی $to" . PHP_EOL;
    }
});
check($count === 7, 'هانوی با ۳ دیسک = ۷ حرکت');
$t = bench_ms(fn () => $c10 = hanoi(10, 'الف', 'ج', 'ب'));
$c10 = hanoi(10, 'الف', 'ج', 'ب');
check($c10 === 1_023, 'هانوی با ۱۰ دیسک = ۱,۰۲۳ حرکت');
$t = bench_ms(fn () => hanoi(20, 'الف', 'ج', 'ب'));
$c20 = hanoi(20, 'الف', 'ج', 'ب');
check($c20 === 1_048_575, 'هانوی با ۲۰ دیسک = 1,048,575 حرکت');
echo sprintf("  هانوی ۲۰ دیسک: %s حرکت در %.1f ms — الگوریتم O(2ⁿ) اما با خروجی به همان بزرگی", number_format($c20), $t) . PHP_EOL;
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۳】 فاکتوریل: بازگشتی، تجمعی، تکراری" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
check(factorial_recursive(20) === 2_432_902_008_176_640_000, '۲۰! با int ۶۴بیتی درست است');
check(factorial_accumulator(20) === factorial_recursive(20), 'نسخه‌ی تجمعی همان نتیجه را می‌دهد');
check(factorial_iterative(20) === factorial_recursive(20), 'نسخه‌ی تکراری همان نتیجه را می‌دهد');
check(factorial_recursive(0) === 1, '۰! = ۱');
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۴】 عمق استک و حافظه: بازگشت عمیق در PHP چقدر جواب می‌دهد؟" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;

/** بازگشت تا عمق n — مقدار را از ته زنجیره برمی‌گرداند */
function deep_sum(int $depth): int
{
    if ($depth === 0) {
        return memory_get_usage(); // گزارش حافظه در عمقِ n
    }
    return deep_sum($depth - 1);
}

$base = memory_get_usage();
$depth = 100_000;
$memAtDepth = deep_sum($depth);
$perFrame = ($memAtDepth - $base) / $depth;
echo sprintf("  عمق تست: %s فراخوانی تو در تو — بدون خطا اجرا شد", number_format($depth)) . PHP_EOL;
echo sprintf("  حافظه‌ی مصرف‌شده توسط قاب‌های استک: %.2f مگابایت (%.0f بایت به‌ازای هر قاب)", ($memAtDepth - $base) / 1024 / 1024, $perFrame) . PHP_EOL;
echo "  توضیح: استک مجازی PHP روی heap ساخته می‌شود؛ محدودیت اصلی memory_limit" . PHP_EOL;
echo "  است نه استکِ سیستم. اما بدون Xdebug محدودیت تودایی ندارید و خطا دیر" . PHP_EOL;
echo "  و بی‌سروصدا ظاهر می‌شود — به همین دلیل عمق‌های ناشناخته را با استک صریح بروید." . PHP_EOL . PHP_EOL;

echo "نتیجه: بازگشت برای ساختارهای خودمتشابه (درخت، گراف، پیمایش) طبیعی‌ترین" . PHP_EOL;
echo "ابزار است؛ برای عمقِ ناشناخته یا داده‌ی خطیِ بزرگ، استک صریح ایمن‌تر است." . PHP_EOL;
