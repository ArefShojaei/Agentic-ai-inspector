<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: لیست پخش موسیقی با لیست پیوندی دوطرفه
 * ترک بعدی/قبلی، افزودن به وسط، حذف و وارونه‌سازی — همان الگوریتم‌های
 * «بعدی/قبلی» پلیرهای واقعی. اجرا:  php project/index.php
 */

require_once __DIR__ . '/../src/LinkedList.php';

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
echo '  لیست پخش موسیقی — لیست پیوندی دوطرفه' . PHP_EOL;
echo str_repeat('=', 62) . PHP_EOL . PHP_EOL;

$playlist = new DoublyLinkedList();

// ---------- ۱) ساخت لیست پخش: افزودنِ انتها O(1) ----------
foreach (['گل‌پونه — مهراد جم', 'بی‌تو — بابک جهانبخش', 'پل — کاوه افاق'] as $track) {
    $playlist->pushBack($track);
}

echo '۱) لیست اولیه:' . PHP_EOL;
foreach ($playlist->toArray() as $i => $t) {
    echo '   ' . ($i + 1) . '. ' . $t . PHP_EOL;
}
check('تعداد ترک‌ها', $playlist->count(), 3);

// ---------- ۲) ناوبری بعدی/قبلی (مثل پلیر واقعی) ----------
echo PHP_EOL . '۲) ناوبری پلیر از ترک دوم (جلو/عقب):' . PHP_EOL;
$current = 1;
echo '   ▶ در حال پخش: ' . $playlist->at($current) . PHP_EOL;
echo '   ⏭ بعدی:      ' . $playlist->at($current + 1) . PHP_EOL;
echo '   ⏮ قبلی:      ' . $playlist->at($current - 1) . PHP_EOL;
check('ناوبری بعدی', $playlist->at(2), 'پل — کاوه افاق');
check('ناوبری قبلی', $playlist->at(0), 'گل‌پونه — مهراد جم');

// ---------- ۳) افزودن به وسط — بدون جابه‌جایی بقیه‌ی ترک‌ها ----------
echo PHP_EOL . '۳) افزودن «تمنا» به جایگاه دوم (وسط لیست):' . PHP_EOL;
$playlist->insertAt(1, 'تمنا — بابک مهره');
echo '   ' . implode('  ⇄  ', $playlist->toArray()) . PHP_EOL;
check('درج در وسط', $playlist->at(1), 'تمنا — بابک مهره');
check('باقی ماندن ترتیب بقیه', $playlist->at(2), 'بی‌تو — بابک جهانبخش');

// ---------- ۴) حذف ----------
echo PHP_EOL . '۴) حذف «بی‌تو» از لیست:' . PHP_EOL;
$idx = $playlist->find('بی‌تو — بابک جهانبخش');
echo "   اندیس پیدا شده: {$idx} (جستجوی خطی O(n))" . PHP_EOL;
$playlist->removeAt($idx);
echo '   ' . implode('  ⇄  ', $playlist->toArray()) . PHP_EOL;
check('حذف انجام شد', $playlist->find('بی‌تو — بابک جهانبخش'), -1);
check('تعداد بعد از حذف', $playlist->count(), 3);

// ---------- ۵) وارونه‌سازی ----------
echo PHP_EOL . '۵) وارونه‌سازی کل لیست (دکمه‌ی Shuffle معکوس):' . PHP_EOL;
$playlist->reverse();
echo '   ' . implode('  ⇄  ', $playlist->toArray()) . PHP_EOL;
check('وارونه‌سازی', $playlist->toArray(), ['پل — کاوه افاق', 'تمنا — بابک مهره', 'گل‌پونه — مهراد جم']);
check('پیمایش از انتها', $playlist->toArrayReverse(), ['گل‌پونه — مهراد جم', 'تمنا — بابک مهره', 'پل — کاوه افاق']);

// ---------- ۶) دو سر لیست: O(1) ----------
echo PHP_EOL . '۶) عملیات دو سر لیست (همه O(1)):' . PHP_EOL;
$playlist->pushFront('باران — سیاوش قمیشی');
$playlist->pushBack('پریشون — مهدی مقدم');
echo '   ' . implode('  ⇄  ', $playlist->toArray()) . PHP_EOL;
check('pushFront', $playlist->at(0), 'باران — سیاوش قمیشی');
check('pushBack', $playlist->at(4), 'پریشون — مهدی مقدم');

$f = $playlist->popFront();
$b = $playlist->popBack();
echo "   popFront: {$f} | popBack: {$b}" . PHP_EOL;
check('popFront', $f, 'باران — سیاوش قمیشی');
check('popBack', $b, 'پریشون — مهدی مقدم');

// ---------- ۷) لیست یک‌طرفه: وارونه‌سازی با سه اشاره‌گر ----------
echo PHP_EOL . '۷) همان کارها با لیست یک‌طرفه (reverse تکراری):' . PHP_EOL;
$singly = new LinkedList();
foreach (['یک', 'دو', 'سه', 'چهار'] as $v) {
    $singly->push($v);
}
$singly->reverse();
echo '   ' . implode(' → ', $singly->toArray()) . PHP_EOL;
check('reverse تک‌طرفه', $singly->toArray(), ['چهار', 'سه', 'دو', 'یک']);
check('find تک‌طرفه', $singly->find('دو'), 2);

echo PHP_EOL . str_repeat('=', 62) . PHP_EOL;
echo 'نتیجه: درج/حذف وسطِ لیست پیوندی بدون جابه‌جایی بقیه انجام می‌شود؛' . PHP_EOL;
echo 'اما دسترسی با اندیس O(n) است — آرایه دقیقاً برعکس این معامله است.' . PHP_EOL;
