<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: کاتالوگ کتاب با BST
 * درج/جستجو/حذف + مقایسه‌ی گام‌های جستجو: درخت متوازن در برابر درختِ زرده در برابر آرایه‌ی خطی.
 * اجرا:  php project/index.php
 */

require_once __DIR__ . '/../src/BinarySearchTree.php';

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
echo '  کاتالوگ کتابخانه با درخت جستجوی دودویی' . PHP_EOL;
echo str_repeat('=', 62) . PHP_EOL . PHP_EOL;

$books = [
    'آواز خون جگر' => 'احمد شاملو',
    'بوف کور' => 'صادق هدایت',
    'سووشون' => 'سیمین دانشور',
    'کلیدر' => 'محمود دولت‌آبادی',
    'مالکو' => 'غلامحسین ساعدی',
    'نفرین زمین' => 'صادق چوبک',
    'هزار و یک شب' => 'ناشناس',
];

/** درج با ترتیب «میانه‌ها اول» تا درخت تقریباً متوازن بماند */
function insertBalanced(BinarySearchTree $tree, array $sorted): void
{
    if ($sorted === []) {
        return;
    }
    $mid = intdiv(count($sorted), 2);
    $tree->insert($sorted[$mid]['title'], $sorted[$mid]['author']);
    insertBalanced($tree, array_slice($sorted, 0, $mid));
    insertBalanced($tree, array_slice($sorted, $mid + 1));
}

// ---------- ۱) ساخت درخت متوازن ----------
$items = [];
foreach ($books as $title => $author) {
    $items[] = ['title' => $title, 'author' => $author];
}
usort($items, static fn (array $a, array $b): int => $a['title'] <=> $b['title']);

$tree = new BinarySearchTree();
insertBalanced($tree, $items);

echo '۱) کاتالوگ بعد از درج ۷ کتاب (ترتیب میانه‌ها → درخت متوازن):' . PHP_EOL;
foreach ($tree->inOrder() as $title => $author) {
    echo "   «{$title}» — {$author}" . PHP_EOL;
}
$sortedTitles = array_column($items, 'title');
check('پیمایش in-order همیشه مرتب است', array_keys($tree->inOrder()), $sortedTitles);
check('تعداد کتاب‌ها', $tree->count(), 7);

// ---------- ۲) جستجو + شمارش گام‌ها ----------
echo PHP_EOL . '۲) جستجوی «نفرین زمین» با شمارش گام:' . PHP_EOL;
$result = $tree->searchWithSteps('نفرین زمین');
echo '   درخت متوازن: ' . $result['steps'] . ' گام (ارتفاع درخت: ' . $tree->height() . ')' . PHP_EOL;
check('پیدا شد', $result['found'], true);
check('نویسنده درست', $result['value'], 'صادق چوبک');

// ---------- ۳) همان داده، درخت زرده (درج به ترتیب مرتب) ----------
echo PHP_EOL . '۳) همان ۷ کتاب، اما با درجِ به‌ترتیبِ مرتب → درختِ زرده:' . PHP_EOL;
$skewed = new BinarySearchTree();
foreach ($items as $it) { // درجِ به‌ترتیبِ مرتب: هر کتابِ جدید بزرگ‌تر از قبلی
    $skewed->insert($it['title'], $it['author']);
}
$resultSkewed = $skewed->searchWithSteps('نفرین زمین');
echo '   ارتفاع درخت زرده: ' . $skewed->height() . ' (به جای ~۲)' . PHP_EOL;
echo '   گام‌های جستجو: ' . $resultSkewed['steps'] . ' گام' . PHP_EOL;
check('درخت زرده گام‌های بیشتری نیاز دارد', $resultSkewed['steps'] > $result['steps'], true);

// ---------- ۴) مقایسه با جستجوی خطی در آرایه‌ی نامرتب ----------
echo PHP_EOL . '۴) مقایسه با جستجوی خطی در آرایه‌ی نامرتب:' . PHP_EOL;
$unsorted = array_keys($books); // ترتیب درجِ اولیه
$linearSteps = 0;
foreach ($unsorted as $i => $t) {
    $linearSteps++;
    if ($t === 'نفرین زمین') {
        break;
    }
}
echo "   آرایه‌ی نامرتب (خطی): {$linearSteps} گام | درخت متوازن: {$result['steps']} گام" . PHP_EOL;
check('درخت متوازن از خطی سریع‌تر است', $result['steps'] < $linearSteps, true);

// ---------- ۵) min / max / حذف ----------
echo PHP_EOL . '۵) کمینه و بیشینه و حذف:' . PHP_EOL;
echo '   اولین کتاب (min): «' . $tree->min() . '»' . PHP_EOL;
echo '   آخرین کتاب (max): «' . $tree->max() . '»' . PHP_EOL;
check('min درست است', $tree->min(), $sortedTitles[0]);
check('max درست است', $tree->max(), $sortedTitles[count($sortedTitles) - 1]);

// حذف گره با دو فرزند: ریشه‌ی درخت متوازن
$deleted = $tree->delete($sortedTitles[3]);
echo '   حذف «' . $sortedTitles[3] . '» (گره با دو فرزند): ' . ($deleted ? 'انجام شد' : 'ناموفق') . PHP_EOL;
check('حذف انجام شد', $deleted, true);
check('بعد از حذف، مرتب‌بودن حفظ شد', array_keys($tree->inOrder()), array_values(array_diff($sortedTitles, [$sortedTitles[3]])));

echo PHP_EOL . str_repeat('=', 62) . PHP_EOL;
echo 'نتیجه: BST با داده‌ی مرتبِ ورودی زرده می‌شود و O(log n) خود را' . PHP_EOL;
echo 'به O(n) تبدیل می‌کند — راه‌حل: درخت متوازن (AVL / قرمز-سیاه).' . PHP_EOL;
