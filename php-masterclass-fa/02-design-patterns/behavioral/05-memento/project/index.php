<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: ذخیره‌ی خودکار (autosave) وضعیت بازی — GameHistory.
 * بازی بازی می‌شود، هر دو اقدام یک autosave می‌گیرد و بعد از «مرگ»
 * بازیکن به آخرین ذخیره برمی‌گردد.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/PlayerMemento.php';
require_once __DIR__ . '/GamePlayer.php';
require_once __DIR__ . '/GameHistory.php';

$player = new GamePlayer();
$history = new GameHistory();

echo '=== شروع بازی ===', PHP_EOL;
echo 'وضعیت اولیه: ', $player->status(), PHP_EOL, PHP_EOL;

echo '=== مرحله ۱: جمع کردن وسایل و سکه ===', PHP_EOL;
$player->pickUp('شمشیر چوبی');
$history->recordAction($player, 'برداشتن شمشیر چوبی');
$player->earnGold(50);
$history->recordAction($player, 'گرفتن ۵۰ سکه');
echo 'وضعیت: ', $player->status(), PHP_EOL, PHP_EOL;

echo '=== مرحله ۲: ورود به مرحله‌ی ۲ و مبارزه ===', PHP_EOL;
$player->enterLevel(2);
$player->pickUp('نوشیدنی جان‌بخش');
$history->recordAction($player, 'برداشتن نوشیدنی');
$player->takeDamage(35);
$history->recordAction($player, 'آسیب دیدن در جنگ');
echo 'وضعیت: ', $player->status(), PHP_EOL, PHP_EOL;

echo '=== مرحله ۳: ذخیره‌ی دستی قبل از غول آخر ===', PHP_EOL;
$history->manualSave($player);
echo 'وضعیت: ', $player->status(), PHP_EOL, PHP_EOL;

echo '=== مرحله ۴: غول آخر همه‌چیز را نابود می‌کند! ===', PHP_EOL;
$player->takeDamage(65);
echo 'وضعیت قبل از بازیابی: ', $player->status(), PHP_EOL;
echo 'بازیکن شکست خورد؛ برگشت به آخرین ذخیره...', PHP_EOL, PHP_EOL;

echo '=== مرحله ۵: بازیابی از آخرین ذخیره ===', PHP_EOL;
$memento = $history->restoreLast($player);
echo 'بازیابی شد از: «', $memento?->label ?? 'جایی نبود!', '»', PHP_EOL;
echo 'وضعیت بعد از بازیابی: ', $player->status(), PHP_EOL, PHP_EOL;

echo '=== ذخیره‌های باقی‌مانده در تاریخچه ===', PHP_EOL;
foreach ($history->listSaves() as $i => $label) {
    echo '  ', $i + 1, '. ', $label, PHP_EOL;
}
echo 'جمع ذخیره‌های قابل‌بازیابی: ', $history->count(), PHP_EOL, PHP_EOL;

echo '=== مرحله ۶: امتحان دوباره‌ی غول آخر (این بار موفق!) ===', PHP_EOL;
$player->earnGold(100);
$history->recordAction($player, 'غربال گنج غول');
echo 'وضعیت نهایی: ', $player->status(), PHP_EOL;
