<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: ساخت لیست پخش (Playlist) با آرایه‌ی پویا
 * نشان می‌دهیم push چطور آموریز O(1) است و shift چرا O(n) —
 * نه با فرمول، بلکه با شمارش جابه‌جایی‌های واقعی.
 * اجرا:  php project/index.php
 */

require_once __DIR__ . '/../src/DynamicArray.php';

/** مقایسه‌ی مقدار واقعی با مقدار موردانتظار؛ در ناسازگاری exception */
function check(string $label, mixed $actual, mixed $expected): void
{
    if ($actual !== $expected) {
        throw new RuntimeException(
            "عدم تطابق در «{$label}»: انتظار «" . var_export($expected, true)
            . '» بود، واقعیت «' . var_export($actual, true) . '»'
        );
    }
    echo "  ✔ {$label}" . PHP_EOL;
}

echo str_repeat('=', 62) . PHP_EOL;
echo '  لیست پخش موسیقی با آرایه‌ی پویا' . PHP_EOL;
echo str_repeat('=', 62) . PHP_EOL . PHP_EOL;

// ---------- ۱) ساخت لیست پخش با push ----------
$playlist = new DynamicArray(initialCapacity: 2);

foreach (['باران — سیاوش قمیشی', 'گل‌پونه — مهراد جم', 'بی‌تو — بابک جهانبخش', 'پل — کاوه افاق'] as $track) {
    $playlist->push($track);
}

echo '۱) لیست اولیه (۴ ترک، ظرفیت از ۲ شروع شد):' . PHP_EOL;
foreach ($playlist->toArray() as $i => $track) {
    echo '   ' . ($i + 1) . '. ' . $track . PHP_EOL;
}
echo '   ظرفیت فعلی: ' . $playlist->capacity()
    . ' (یک رشد: ۲ → ۴؛ رشد بعدی در push پنجم اتفاق می‌افتد؛ هر رشد یک‌باره O(n) اما میانگینش O(1) آموریز)' . PHP_EOL;
check('رشد ظرفیت تا ۴', $playlist->capacity(), 4);
check('یک بار رشد رخ داده', $playlist->resizes, 1);

// ---------- ۲) درج در وسط ----------
$playlist->insertAt(2, 'تمنا — بابک مهره');
echo PHP_EOL . '۲) درج «تمنا» در جایگاه سوم (اندیس ۲):' . PHP_EOL;
echo '   ' . implode(' | ', $playlist->toArray()) . PHP_EOL;
check('درج در وسط', $playlist->get(2), 'تمنا — بابک مهره');

// ---------- ۳) push در برابر unshift؛ شمارش جابه‌جایی‌ها ----------
echo PHP_EOL . '۳) هزینه‌ی پنهان: push در برابر unshift' . PHP_EOL;

// سناریو A: هزار push پشت سر هم
$dyn = new DynamicArray(initialCapacity: 1024);
$dyn->resetCounters();
for ($i = 0; $i < 1000; $i++) {
    $dyn->push("ترک {$i}");
}
echo "   ۱۰۰۰ بار push  →  جابه‌جایی عنصر: {$dyn->moves} (فقط هنگام رشد ظرفیت)" . PHP_EOL;
check('push بدون جابه‌جایی عنصر', $dyn->moves, 0);

// سناریو B: هزار unshift پشت سر هم
$dyn = new DynamicArray(initialCapacity: 1024);
for ($i = 0; $i < 1000; $i++) {
    $dyn->unshift("ترک {$i}");
}
echo "   ۱۰۰۰ بار unshift →  جابه‌جایی عنصر: " . number_format($dyn->moves) . PHP_EOL;
check('unshift همیشه کل لیست را جابه‌جا می‌کند', $dyn->moves >= 499_500, true);

// ---------- ۴) حذف از ابتدا در برابر انتها ----------
$dyn = new DynamicArray(initialCapacity: 1024);
for ($i = 0; $i < 100; $i++) {
    $dyn->push($i);
}

$dyn->resetCounters();
for ($i = 0; $i < 100; $i++) {
    $dyn->pop();
}
echo "   ۱۰۰ بار pop   →  جابه‌جایی عنصر: {$dyn->moves}" . PHP_EOL;
check('pop بدون جابه‌جایی', $dyn->moves, 0);

for ($i = 0; $i < 100; $i++) {
    $dyn->push($i);
}
$dyn->resetCounters();
for ($i = 0; $i < 100; $i++) {
    $dyn->shift();
}
echo "   ۱۰۰ بار shift  →  جابه‌جایی عنصر: " . number_format($dyn->moves) . PHP_EOL;
check('shift کل بافر را می‌کشد', $dyn->moves >= 4_950, true);

// ---------- ۵) شبیه‌سازی صفحه‌بندی صفحه‌ی اول لیست ----------
echo PHP_EOL . '۴) خروجی نهایی لیست پخش:' . PHP_EOL;
foreach ($playlist->toArray() as $i => $track) {
    echo '   ' . ($i + 1) . '. ' . $track . PHP_EOL;
}
check('تعداد ترک‌ها', $playlist->count(), 5);

// حذف یک ترک و نمایش نتیجه
$removed = $playlist->removeAt(0);
echo '   حذف «' . $removed . '» از ابتدای لیست' . PHP_EOL;
check('حذف از ابتدا', $playlist->count(), 4);
check('ترک جدیدِ اول', $playlist->get(0), 'گل‌پونه — مهراد جم');

echo PHP_EOL . str_repeat('=', 62) . PHP_EOL;
echo 'نتیجه: push/pop آموریز O(1)؛ unshift/shift همان array_unshift/array_shift' . PHP_EOL;
echo 'داخلی PHP یعنی O(n) — عدد بالا را دیدید، نه فرمول را.' . PHP_EOL;
