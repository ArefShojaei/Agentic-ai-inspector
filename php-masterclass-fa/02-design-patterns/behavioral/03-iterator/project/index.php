<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: پیمایش سبد خرید (تکرارگر دست‌ساز) و پلی‌لیست (Generator).
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/CartItem.php';
require_once __DIR__ . '/Cart.php';
require_once __DIR__ . '/Song.php';
require_once __DIR__ . '/Playlist.php';

echo '=== بخش ۱: سبد خرید با تکرارگر دست‌ساز (Iterator) ===', PHP_EOL;

$cart = new Cart();
$cart->addItem(new CartItem('کتاب Clean Code', 450_000), 'row-101');
$cart->addItem(new CartItem('ماگ قهوه', 180_000, qty: 2), 'row-102');
$cart->addItem(new CartItem('کابل Type-C', 95_000), 'row-103');

// مصرف‌کننده فقط foreach — نمی‌داند داخل Cart آرایه است یا درخت
foreach ($cart as $rowId => $item) {
    printf(
        "  %s: %s × %d = %s تومان%s",
        $rowId,
        $item->name,
        $item->qty,
        number_format($item->subtotal()),
        PHP_EOL,
    );
}
printf('  مجموع سبد (%d قلم): %s تومان%s', count($cart), number_format($cart->total()), PHP_EOL);

echo PHP_EOL, 'حذف یک ردیف و پیمایش دوباره:', PHP_EOL;
$cart->removeItem('row-102');
foreach ($cart as $rowId => $item) {
    echo "  باقی‌مانده: {$item->name}", PHP_EOL;
}

echo PHP_EOL, '=== بخش ۲: پلی‌لیست با Generator (yield) ===', PHP_EOL;

$playlist = new Playlist([
    new Song('قدم‌زنی زیر باران', 214),
    new Song('ملودی کوتاه', 45),
    new Song('شب تهران', 187),
    new Song('پیش‌درآمد', 52),
]);

echo 'پخش ترتیبی:', PHP_EOL;
foreach ($playlist->play() as $i => $song) {
    printf('  %d. %s (%s)%s', $i + 1, $song->title, $song->durationLabel(), PHP_EOL);
}

echo 'پخش معکوس:', PHP_EOL;
foreach ($playlist->playReversed() as $song) {
    echo '  ', $song->title, ' (', $song->durationLabel(), ')', PHP_EOL;
}

echo 'آهنگ‌های کوتاه‌تر از ۱ دقیقه (فیلتر تنبل):', PHP_EOL;
$found = false;
foreach ($playlist->shortSongs() as $song) {
    $found = true;
    echo '  ', $song->title, ' (', $song->durationLabel(), ')', PHP_EOL;
}
echo $found ? '' : '  موردی نبود.', PHP_EOL;

// Generator با Traversable سازگار است؛ یعنی در هر جایی که Iterator پذیرفته
// می‌شود، خروجی yield هم پذیرفته می‌شود (مثلاً در iterator_count).
echo PHP_EOL, '=== نکته: Generator در هر جای Iterator کار می‌کند ===', PHP_EOL;
echo 'خروجی yield از نوع Generator است و Traversable است؛ شمارش با iterator_count: ',
    iterator_count($playlist->play()), ' آهنگ', PHP_EOL;
