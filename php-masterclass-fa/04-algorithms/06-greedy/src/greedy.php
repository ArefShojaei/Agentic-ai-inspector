<?php

declare(strict_types=1);

/**
 * الگوریتم‌های حریصانه (Greedy) — هر مرحله بهترین انتخابِ محلیِ ممکن
 */

/**
 * خرج‌دادن سکه (خوارت) — O(n) زمان روی سکه‌های مرتب نزولی
 * هر بار بزرگ‌ترین سکنِ ممکن را می‌گیریم.
 * هشدار: فقط روی «سکه‌های استاندارد» بهینه است؛ دستگاه سکه‌ی دلخواه ممکن است
 * جواب حریص را غیربهینه کند (مثالش در پروژه: سکه‌های {1,3,4}).
 * خروجی: نگاشت «مقدار سکه → تعداد» یا null اگر نتوان دقیق پرداخت کرد.
 */
function coin_change_greedy(array $coinsDesc, int $amount): ?array
{
    $used = [];
    $rest = $amount;
    foreach ($coinsDesc as $coin) {
        if ($coin <= 0) {
            throw new InvalidArgumentException('سکه باید مثبت باشد');
        }
        if ($rest >= $coin) {
            $used[$coin] = intdiv($rest, $coin);
            $rest %= $coin;
        }
    }
    return $rest === 0 ? $used : null;
}

/**
 * انتخاب فعالیت — O(n log n) زمان (مرتب‌سازی بر پایه‌ی پایان)، O(1) حافظه‌ی اضافه
 * فعالیتی که زودتر تمام می‌شود را می‌گیریم؛ خاصیت انتخاب حریص:
 * انتخابِ زودترین پایان، هرگز انتخاب‌های بعدی را محدودتر نمی‌کند.
 */
function activity_selection(array $activities): array
{
    usort($activities, fn ($a, $b) => $a['end'] <=> $b['end']);
    $chosen = [];
    $lastEnd = PHP_INT_MIN;
    foreach ($activities as $act) {
        if ($act['start'] >= $lastEnd) {
            $chosen[] = $act;
            $lastEnd = $act['end'];
        }
    }
    return $chosen;
}

/**
 * کوله‌پشتی کسری — O(n log n) زمان
 * مرتب‌سازی بر اساس نسبت «ارزش به واحد وزن»؛ کوله را با ارزش‌ترین اجناس
 * پر می‌کنیم و آخرین جنس را «برش» می‌زنیم. برای نسخه‌ی کسری، حریص بهینه است
 * (برخلاف نسخه‌ی 0/1 که مبحث برنامه‌نویسی پویا جوابش را می‌دهد).
 */
function fractional_knapsack(int $capacity, array $items): array
{
    usort($items, fn ($a, $b) => ($b['value'] / $b['weight']) <=> ($a['value'] / $a['weight']));
    $totalValue = 0.0;
    $taken = [];
    foreach ($items as $item) {
        if ($capacity <= 0) {
            break;
        }
        $w = min($item['weight'], $capacity);
        $totalValue += $item['value'] * ($w / $item['weight']);
        $taken[] = ['name' => $item['name'], 'weight' => $w, 'fraction' => $w / $item['weight']];
        $capacity -= $w;
    }
    return ['totalValue' => $totalValue, 'taken' => $taken];
}

/**
 * کدگذاری هافمن (مفهومی) — O(n log n) با مرتب‌سازی نگه‌داشته‌شده‌ی صف
 * دو گره با کمترین فراوانی را با یک پدر مشترک ترکیب می‌کنیم و تکرار می‌کنیم
 * تا یک درخت بماند؛ کد هر برگ = مسیر ریشه تا برگ (0 چپ، 1 راست).
 * فشرده‌سازی واقعی انجام نمی‌شود؛ هدف دیدنِ ساختار و طول میانگین کد است.
 */
function huffman_codes(array $frequencies): array
{
    if ($frequencies === []) {
        return [];
    }
    $queue = [];
    foreach ($frequencies as $symbol => $freq) {
        $queue[] = ['freq' => $freq, 'symbol' => $symbol, 'left' => null, 'right' => null];
    }
    usort($queue, fn ($a, $b) => $a['freq'] <=> $b['freq']);
    while (count($queue) > 1) {
        $a = array_shift($queue); // کمترین فراوانی
        $b = array_shift($queue); // دومین کمترین
        $queue[] = ['freq' => $a['freq'] + $b['freq'], 'symbol' => null, 'left' => $a, 'right' => $b];
        usort($queue, fn ($x, $y) => $x['freq'] <=> $y['freq']);
    }
    $codes = [];
    $assign = function (array $node, string $prefix) use (&$assign, &$codes): void {
        if ($node['symbol'] !== null) {
            $codes[$node['symbol']] = $prefix !== '' ? $prefix : '0';
            return;
        }
        $assign($node['left'], $prefix . '0');
        $assign($node['right'], $prefix . '1');
    };
    $assign($queue[0], '');
    return $codes;
}
