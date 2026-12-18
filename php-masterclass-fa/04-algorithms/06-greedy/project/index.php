<?php

declare(strict_types=1);

/**
 * پروژه‌ی مبحث حریصانه:
 * ۱) زمان‌بندی شیفت‌های کارخانه (انتخاب فعالیت) + اثبات با brute force
 * ۲) کوله‌پشتی کسری لجستیک بار
 * ۳) سکه: جایی که حریص بهینه «نیست»
 * ۴) هافمن مفهومی روی متن فارسی
 */

require_once __DIR__ . '/../src/greedy.php';

function check(bool $condition, string $label): void
{
    if (!$condition) {
        fwrite(STDERR, "خطای راستی‌آزمایی: {$label}" . PHP_EOL);
        exit(1);
    }
    echo "  ✓ {$label}" . PHP_EOL;
}

echo "╔══════════════════════════════════════════════════════════════╗" . PHP_EOL;
echo "║   مبحث ۰۶ — حریصانه: شیفت کارخانه، لجستیک بار و سکه           ║" . PHP_EOL;
echo "╚══════════════════════════════════════════════════════════════╝" . PHP_EOL . PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۱】 زمان‌بندی شیفت‌های کارخانه — بیشترین شیفتِ غیرهم‌پوشان" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$shifts = [
    ['name' => 'خط تولید الف', 'start' => 8,  'end' => 10],
    ['name' => 'بسته‌بندی',     'start' => 9,  'end' => 12],
    ['name' => 'کنترل کیفیت',   'start' => 10, 'end' => 13],
    ['name' => 'تعمیرات',       'start' => 12, 'end' => 15],
    ['name' => 'بارگیری',       'start' => 14, 'end' => 16],
    ['name' => 'نظافت',        'start' => 15, 'end' => 17],
    ['name' => 'حراست شبانه',   'start' => 16, 'end' => 20],
];
$chosen = activity_selection($shifts);
echo "  شیفت‌های انتخاب‌شده:" . PHP_EOL;
foreach ($chosen as $s) {
    echo sprintf("    %s (%02d:00 تا %02d:00)", $s['name'], $s['start'], $s['end']) . PHP_EOL;
}
// راستی‌آزمایی با brute force: بررسی همه‌ی زیرمجموعه‌ها (۲⁷ = ۱۲۸ حالت)
$best = 0;
$n = count($shifts);
for ($mask = 0; $mask < (1 << $n); $mask++) {
    $ok = true;
    $cnt = 0;
    for ($i = 0; $i < $n; $i++) {
        if ($mask & (1 << $i)) {
            $cnt++;
            for ($j = $i + 1; $j < $n; $j++) {
                if ($mask & (1 << $j)) {
                    if ($shifts[$i]['start'] < $shifts[$j]['end'] && $shifts[$j]['start'] < $shifts[$i]['end']) {
                        $ok = false;
                        break 2;
                    }
                }
            }
        }
    }
    if ($ok) {
        $best = max($best, $cnt);
    }
}
check(count($chosen) === $best, "انتخاب حریص ($best شیفت) با بهینه‌ی brute force یکی است");
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۲】 کوله‌پشتی کسری لجستیک — کامیون ۱۰ تنی" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$cargo = [
    ['name' => 'ماشین‌آلات', 'weight' => 6, 'value' => 30],  // نسبت 5
    ['name' => 'الکترونیک', 'weight' => 4, 'value' => 28],  // نسبت 7
    ['name' => 'پوشاک',     'weight' => 5, 'value' => 20],  // نسبت 4
    ['name' => 'دارو',      'weight' => 3, 'value' => 18],  // نسبت 6
];
$result = fractional_knapsack(10, $cargo);
foreach ($result['taken'] as $t) {
    $pct = (int) round($t['fraction'] * 100);
    echo sprintf("    %s: %.1f تن (%d%% بار)", $t['name'], $t['weight'], $pct) . PHP_EOL;
}
echo sprintf("  ارزش کل بار: %.0f واحد", $result['totalValue']) . PHP_EOL;
// کسری همیشه >= همان کوله‌ی 0/1 است (فضای جواب بزرگ‌تر)
check(abs($result['totalValue'] - 61.0) < 0.001, 'ارزش بهینه کسری = ۶۱ (الکترونیک کامل + دارو کامل + نصف ماشین‌آلات)');
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۳】 سکه: کِی حریص بهینه نیست؟" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$toman = coin_change_greedy([50_000, 20_000, 10_000, 5_000, 2_000, 1_000], 86_000);
check(array_sum($toman) === 5, '۸۶ هزار تومان با سکه‌های استاندارد = ۵ اسکناس');
echo "  ۸۶,۰۰۰ تومان: " . implode(' + ', array_map(fn ($c, $k) => "{$k}×{$c}", array_keys($toman), $toman)) . PHP_EOL;
// دستگاه سکه‌ی مشکل‌ساز: {۱، ۳، ۴} و مبلغ ۶
$bad = coin_change_greedy([4, 3, 1], 6);      // حریص: ۴+۱+۱ = ۳ سکه
$optimal = 2;                                 // بهینه واقعی: ۳+۳
check(array_sum($bad) === 3, 'حریص روی سکه‌های {1,3,4} برای مبلغ ۶ → ۳ سکه (۴+۱+۱)');
echo "  اما بهینه واقعی: ۲ سکه (۳+۳) → حریص ۵۰٪ بدتر!" . PHP_EOL;
echo "  نتیجه: قبل از اعتماد به حریص، خاصیت انتخاب حریص (greedy choice property)" . PHP_EOL;
echo "  را اثبات یا حداقل با brute force روی نمونه‌های کوچک بسنجید." . PHP_EOL . PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۴】 هافمن مفهومی — کدگذاری متن فارسی" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$text = 'سلام دنیای سلامتی سلام بر دنیای برنامه‌نویسی';
$freq = [];
foreach (mb_str_split($text) as $ch) {
    if ($ch === ' ') {
        continue;
    }
    $freq[$ch] = ($freq[$ch] ?? 0) + 1;
}
$codes = huffman_codes($freq);
$avg = 0.0;
$total = array_sum($freq);
foreach ($codes as $sym => $code) {
    $avg += strlen($code) * $freq[$sym] / $total;
}
foreach (array_slice($codes, 0, 5, true) as $sym => $code) {
    echo "    «{$sym}» ({$freq[$sym]} بار) → {$code}" . PHP_EOL;
}
echo sprintf("  طول میانگین کد هافمن: %.2f بیت در برابر ۸ بیتِ ثابت → صرفه‌جویی %.0f%%", $avg, (1 - $avg / 8) * 100) . PHP_EOL;
echo PHP_EOL;
echo "جمع‌بندی: حریصانه سریع و ساده است (معمولاً یک مرتب‌سازی + یک گذر)،" . PHP_EOL;
echo "اما فقط وقتی درست است که انتخابِ محلی، جهانی را خراب نکند." . PHP_EOL;
