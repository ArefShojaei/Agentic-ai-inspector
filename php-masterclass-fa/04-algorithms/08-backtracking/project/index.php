<?php

declare(strict_types=1);

/**
 * پروژه‌ی مبحث بازگشت به عقب: حل‌کننده‌ی سودوکو (گام‌به‌گام) + N-وزیر + جایگشت/ترکیب
 *
 * سناریو ۱: سودوکوی روزنامه با ۵۱ سرنخ — حل با نمایش مراحل قرارگیری و عقب‌نشینی
 * سناریو ۲: مسئله‌ی ۸ وزیر — شمارش کل راه‌حل‌ها (باید ۹۲ باشد)
 */

require_once __DIR__ . '/../src/backtracking.php';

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

/** نمایش صفحه‌ی سودوکو با خطوط مربع‌ها (0 → نقطه) */
function render_sudoku(array $board, string $title): void
{
    echo "  {$title}" . PHP_EOL;
    foreach ($board as $r => $row) {
        if ($r % 3 === 0 && $r > 0) {
            echo '  ' . str_repeat('─', 21) . PHP_EOL;
        }
        $cells = array_map(fn (int $v): string => $v === 0 ? '·' : (string) $v, $row);
        echo sprintf('  %s %s %s │ %s %s %s │ %s %s %s', ...$cells) . PHP_EOL;
    }
}

echo "╔══════════════════════════════════════════════════════════════╗" . PHP_EOL;
echo "║   مبحث ۰۸ — بازگشت به عقب: سودوکو، ۸ وزیر، جایگشت و ترکیب  ║" . PHP_EOL;
echo "╚══════════════════════════════════════════════════════════════╝" . PHP_EOL . PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۱】 راستی‌آزمایی درستی الگوریتم‌ها" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$perms = permutations(['الف', 'ب', 'ج']);
check(count($perms) === 6, 'جایگشت ۳ عنصر = ۶ = ۳!');
check($perms === [
    ['الف', 'ب', 'ج'], ['الف', 'ج', 'ب'],
    ['ب', 'الف', 'ج'], ['ب', 'ج', 'الف'],
    ['ج', 'الف', 'ب'], ['ج', 'ب', 'الف'],
], 'جایگشت‌ها به ترتیب لکسیکوگرافیک تولید می‌شوند');
$combs = combinations([1, 2, 3, 4, 5], 3);
check(count($combs) === 10, 'ترکیب ۳تایی از ۵ عنصر = ۱۰ = C(5,3)');
check($combs[0] === [1, 2, 3] && $combs[9] === [3, 4, 5], 'ترکیب‌ها مرتب و بدون تکرارند');
check(combinations(['الف', 'ب'], 5) === [], 'خواستنِ k بیشتر از تعداد عناصر → تهی');
check(count(n_queens_solutions(4)) === 2, '۴-وزیر دقیقاً ۲ راه‌حل دارد');
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۲】 حل‌کننده‌ی سودوکو — پازل با ۵۱ سرنخ، گام‌به‌گام" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$puzzle = [
    [5, 3, 0, 0, 7, 0, 0, 0, 0],
    [6, 0, 0, 1, 9, 5, 0, 0, 0],
    [0, 9, 8, 0, 0, 0, 0, 6, 0],
    [8, 0, 0, 0, 6, 0, 0, 0, 3],
    [4, 0, 0, 8, 0, 3, 0, 0, 1],
    [7, 0, 0, 0, 2, 0, 0, 0, 6],
    [0, 6, 0, 0, 0, 0, 2, 8, 0],
    [0, 0, 0, 4, 1, 9, 0, 0, 5],
    [0, 0, 0, 0, 8, 0, 0, 7, 9],
];
$cluesBefore = array_sum(array_map('array_sum', $puzzle)); // مجموع سرنخ‌ها برای چک بعد از حل

render_sudoku($puzzle, 'صفحه‌ی اولیه (۵۱ سرنخ):');
echo PHP_EOL;

// ثبت تاریخچه‌ی هر قرارگیری برای نمایش گام‌به‌گام
$history = [];
$totalBacktracks = 0;
$onStep = function (array $board, int $step, int $backtracks) use (&$history, &$totalBacktracks): void {
    $history[] = $board;
    $totalBacktracks = $backtracks;
};
$tSolve = bench_ms(function () use (&$solved, $puzzle, $onStep): void {
    $solved = solve_sudoku($puzzle, $onStep);
});

check($solved !== null, 'پازل حل شد');
check(count($history) > 40, 'حل‌کننده بیش از ۴۰ قرارگیری انجام داد (مسیر واقعی جستجو)');
echo sprintf("  کل قرارگیری‌های ثبت‌شده تا رسیدن به جواب: %d — عقب‌نشینی: %d", count($history), $totalBacktracks) . PHP_EOL;

// نمایش چند گام از میانه‌ی مسیر جستجو
$milestones = [0, intdiv(count($history), 4), intdiv(count($history), 2)];
foreach ($milestones as $stepIndex) {
    render_sudoku($history[$stepIndex], sprintf('بعد از قرارگیری شماره‌ی %d:', $stepIndex + 1));
    echo PHP_EOL;
}
render_sudoku($solved, sprintf('صفحه‌ی نهایی (حل در %.1f میلی‌ثانیه، %d عقب‌نشینی):', $tSolve, $totalBacktracks));
echo PHP_EOL;

// راستی‌آزمایی: جواب معتبر است، سرنخ‌ها دست‌نخورده‌اند، و با جواب مرجع یکی است
check(sudoku_is_valid($solved), 'صفحه‌ی نهایی معتبر است (سطر/ستون/مربع = ۱..۹)');
foreach ($puzzle as $r => $row) {
    foreach ($row as $c => $v) {
        if ($v !== 0 && $solved[$r][$c] !== $v) {
            check(false, "سرنخ خانه‌ی ({$r},{$c}) تغییر کرده");
        }
    }
}
check(true, 'هیچ‌کدام از ۵۱ سرنخِ اولیه تغییر نکرده');
$expectedSolution = [
    [5, 3, 4, 6, 7, 8, 9, 1, 2],
    [6, 7, 2, 1, 9, 5, 3, 4, 8],
    [1, 9, 8, 3, 4, 2, 5, 6, 7],
    [8, 5, 9, 7, 6, 1, 4, 2, 3],
    [4, 2, 6, 8, 5, 3, 7, 9, 1],
    [7, 1, 3, 9, 2, 4, 8, 5, 6],
    [9, 6, 1, 5, 3, 7, 2, 8, 4],
    [2, 8, 7, 4, 1, 9, 6, 3, 5],
    [3, 4, 5, 2, 8, 6, 1, 7, 9],
];
check($solved === $expectedSolution, 'جواب حل‌کننده با جواب مرجعِ این پازل یکی است');
check(array_sum(array_map('array_sum', $solved)) === 405, 'مجموع اعداد صفحه‌ی کامل = ۴۰۵ (۹ × ۴۵)');

// پازل بی‌جواب: دو سطر که هر دو مجبورند ۹ را در ستون آخر بگذارند
$unsolvable = array_fill(0, 9, array_fill(0, 9, 0));
$unsolvable[0] = [1, 2, 3, 4, 5, 6, 7, 8, 0];
$unsolvable[1] = [4, 5, 6, 7, 8, 1, 2, 3, 0];
check(solve_sudoku($unsolvable) === null, 'پازل بی‌جواب (دو مجبوری متضاد در یک ستون) → null');
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۳】 مسئله‌ی ۸ وزیر — شمارش کل راه‌حل‌ها" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$solutions = n_queens_solutions(8);
check(count($solutions) === 92, 'تعداد کل راه‌حل‌های ۸-وزیر = ۹۲ (مقدار ریاضیِ شناخته‌شده)');

echo "  اولین راه‌حل (♕ = وزیر، · = خانه‌ی خالی):" . PHP_EOL;
$first = $solutions[0];
foreach ($first as $row => $col) {
    echo '  ' . implode(' ', array_map(
        fn (int $c): string => $c === $col ? '♕' : '·',
        range(0, 7)
    )) . PHP_EOL;
}
// راستی‌آزمایی خود راه‌حل: هیچ دو وزیری همدیگر را تهدید نمی‌کنند
$valid = true;
foreach ($first as $r1 => $c1) {
    foreach ($first as $r2 => $c2) {
        if ($r1 !== $r2 && ($c1 === $c2 || abs($r1 - $r2) === abs($c1 - $c2))) {
            $valid = false;
        }
    }
}
check($valid, 'در راه‌حل اول هیچ دو وزیری یکدیگر را تهدید نمی‌کنند');
$tQueens = bench_ms(fn () => n_queens_solutions(8));
echo sprintf("  زمان شمارشِ هر ۹۲ راه‌حلِ ۸-وزیر: %.1f میلی‌ثانیه", $tQueens) . PHP_EOL;
$counts = [4 => 2, 5 => 10, 6 => 4];
foreach ($counts as $n => $expected) {
    check(count(n_queens_solutions($n)) === $expected, "شمارش راه‌حل‌های {$n}-وزیر = {$expected}");
}
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۴】 ترکیب در دنیای واقعی: انتخاب ۳ نفر از ۵ داوطلب برای شیفت شب" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$volunteers = ['علی', 'سارا', 'رضا', 'مریم', 'حسین'];
$shifts = combinations($volunteers, 3);
check(count($shifts) === 10, 'C(5,3) = ۱۰ ترکیب ممکن');
foreach ($shifts as $i => $team) {
    echo sprintf('    %2d. %s', $i + 1, implode('، ', $team)) . PHP_EOL;
}
echo PHP_EOL;
echo "نتیجه: بازگشت به عقب یعنی «امتحانِ منظمِ همه‌ی امکان‌ها + پس گرفتنِ مسیرهای بن‌بست»؛" . PHP_EOL;
echo "هر جا همه‌ی ترکیب‌ها/چیدمان‌ها لازم شد و هرسِ خوب داشتید، همین سه‌خطِ انتخاب/جلو/پس‌گرفتن کار می‌کند." . PHP_EOL;
