<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: پیشنهاددهنده‌ی خودکار (Autocomplete) فارسی
 * جستجو با پیشوند + شمارش کلمات + حذف واژه — همه با Trie.
 * اجرا:  php project/index.php
 */

require_once __DIR__ . '/../src/Trie.php';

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
echo '  پیشنهاددهنده‌ی خودکار فارسی با Trie' . PHP_EOL;
echo str_repeat('=', 62) . PHP_EOL . PHP_EOL;

// ---------- ۱) ساخت واژه‌نامه ----------
$trie = new Trie();
$corpus = 'برنامه برنامه برنامه‌نویسی برنامه‌نویس کتاب کتابخانه کتابدار کد کدنویسی';

$freq = [];
foreach (preg_split('/\s+/u', trim($corpus)) ?: [] as $word) {
    $trie->insert($word);
    $freq[$word] = ($freq[$word] ?? 0) + 1;
}
echo "۱) واژه‌نامه از این جمله ساخته شد: «{$corpus}»" . PHP_EOL;
echo '   تعداد واژه‌های متمایز: ' . $trie->count() . PHP_EOL;
check('شمارش واژه‌های متمایز', $trie->count(), 8);

// ---------- ۲) جستجوی پیشوندی (autocomplete) ----------
echo PHP_EOL . '۲) تایپ «برنامه» → پیشنهادها:' . PHP_EOL;
$suggestions = $trie->wordsWithPrefix('برنامه');
// مرتب‌سازی بر اساس فرکانس (مثل باکس پیشنهاد واقعی)
uasort($suggestions, static fn (int $a, int $b): int => $b <=> $a);
foreach ($suggestions as $word => $f) {
    echo "   • {$word} ({$f} بار دیده شده)" . PHP_EOL;
}
check('سه پیشنهاد برای «برنامه»', array_keys($trie->wordsWithPrefix('برنامه')), ['برنامه', 'برنامه‌نویس', 'برنامه‌نویسی']);
check('فرکانس «برنامه» = ۲', $trie->wordsWithPrefix('برنامه')['برنامه'], 2);

echo PHP_EOL . '   تایپ «کتاب» → پیشنهادها:' . PHP_EOL;
foreach ($trie->wordsWithPrefix('کتاب') as $word => $f) {
    echo "   • {$word} ({$f})" . PHP_EOL;
}
check('سه پیشنهاد برای «کتاب»', array_keys($trie->wordsWithPrefix('کتاب')), ['کتاب', 'کتابخانه', 'کتابدار']);

// ---------- ۳) search در برابر startsWith ----------
echo PHP_EOL . '۳) تفاوت کلمه‌ی کامل و پیشوند:' . PHP_EOL;
echo '   search("کتابخانه"): ' . ($trie->search('کتابخانه') ? 'بله، کلمه‌ی کامل' : 'خیر') . PHP_EOL;
echo '   search("کتاب‌ها"): ' . ($trie->search('کتاب‌ها') ? 'بله' : 'خیر — این پیشوند/کلمه نیست') . PHP_EOL;
echo '   startsWith("کد"): ' . ($trie->startsWith('کد') ? 'بله، پیشوندی موجود است' : 'خیر') . PHP_EOL;
check('کلمه‌ی کامل پیدا می‌شود', $trie->search('کتابخانه'), true);
check('کلمه‌ی ناموجود', $trie->search('کتاب‌ها'), false);
check('پیشوند «کد» موجود است', $trie->startsWith('کد'), true);
check('«کتا» فقط پیشوند است، نه کلمه', $trie->search('کتا'), false);
check('اما startsWith("کتا") درست است', $trie->startsWith('کتا'), true);

// ---------- ۴) حذف واژه ----------
echo PHP_EOL . '۴) حذف «کتابدار» از واژه‌نامه:' . PHP_EOL;
$deleted = $trie->delete('کتابدار');
echo '   حذف: ' . ($deleted ? 'انجام شد؛ شاخه‌ی بی‌استفاده هرس شد' : 'انجام نشد') . PHP_EOL;
check('حذف انجام شد', $deleted, true);
check('دیگر کلمه‌ی کامل نیست', $trie->search('کتابدار'), false);
check('پیشوند «کتاب» هنوز هست', $trie->startsWith('کتاب'), true);
check('تعداد واژه‌ها یکی کم شد', $trie->count(), 7);
check('حذف واژه‌ی غایب ناکام می‌ماند', $trie->delete('کتابدار'), false);

echo PHP_EOL . str_repeat('=', 62) . PHP_EOL;
echo 'نتیجه: هر چه واژه‌نامه بزرگ‌تر شود، جستجوی پیشوندی Trie همچنان' . PHP_EOL;
echo 'فقط به طولِ پیشوندِ تایپ‌شده وابسته است، نه به تعداد واژه‌ها.' . PHP_EOL;
