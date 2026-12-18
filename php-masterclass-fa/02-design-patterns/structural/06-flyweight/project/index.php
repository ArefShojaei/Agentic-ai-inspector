<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: رندر نقشه‌ی شهر با ۵۰٬۰۰۰ مارکر — «با» و «بدون» اشتراکِ حالتِ مشترک.
 * حافظه‌ی واقعی با memory_get_usage اندازه‌گیری می‌شود.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/CityMap.php';
require_once __DIR__ . '/MarkerStyleFactory.php';

const MARKER_COUNT = 50_000;
const TYPES = ['tree', 'building', 'car', 'bench'];

/** فرمت خوانای بایت‌ها */
function formatBytes(int $bytes): string
{
    return number_format($bytes / 1_048_576, 2) . ' مگابایت (' . number_format($bytes) . ' بایت)';
}

mt_srand(42); // مختصات و نوع‌ها در دو سناریو یکسان بمانند

// ════════ سناریوی ۱: بدون اشتراک — هر مارکر استایل و اسپرایتِ خودش را دارد ════════
echo '══════ ۱) بدون Flyweight — هر مارکر یک MarkerStyle و اسپرایتِ تازه ══════', PHP_EOL;
$before = memory_get_usage();
$naiveMap = new CityMap();

for ($i = 0; $i < MARKER_COUNT; $i++) {
    $type = TYPES[mt_rand(0, count(TYPES) - 1)];
    // ❌ برای هر مارکر: یک شیءِ استایلِ تازه + یک اسپرایتِ ۳۸۴ بایتیِ تازه
    $naiveMap->add(new Marker(mt_rand(0, 9_999), mt_rand(0, 9_999), MarkerStyle::for($type)));
}

$naiveMemory = memory_get_usage() - $before;
echo 'مارکرها: ', number_format($naiveMap->count()), PHP_EOL;
echo 'حافظه‌ی مصرفی: ', formatBytes($naiveMemory), PHP_EOL;
echo 'میانگین به‌ازای هر مارکر: ', number_format($naiveMemory / MARKER_COUNT), ' بایت', PHP_EOL;
echo 'پیش‌نمایش (۵ نمونه):', PHP_EOL, $naiveMap->preview(), PHP_EOL;

// آزادسازی قبل از سناریوی بعدی تا اندازه‌گیری‌ها روی هم نیفتند
unset($naiveMap);
gc_collect_cycles();

// ════════ سناریوی ۲: با کارخانه‌ی وزن‌سبک — فقط ۴ شیءِ استایل مشترک ════════
echo PHP_EOL, '══════ ۲) با Flyweight — استایل از کارخانه‌ی اشتراکی می‌آید ══════', PHP_EOL;
mt_srand(42); // همان دنباله‌ی نوع‌ها و مختصاتِ قبل
$before = memory_get_usage();
$factory = new MarkerStyleFactory();
$sharedMap = new CityMap();

for ($i = 0; $i < MARKER_COUNT; $i++) {
    $type = TYPES[mt_rand(0, count(TYPES) - 1)];
    // ✅ هر مارکر فقط مختصاتِ خودش را دارد؛ استایل بین همه تقسیم شده
    $sharedMap->add(new Marker(mt_rand(0, 9_999), mt_rand(0, 9_999), $factory->get($type)));
}

$sharedMemory = memory_get_usage() - $before;
echo 'مارکرها: ', number_format($sharedMap->count()), PHP_EOL;
echo 'حافظه‌ی مصرفی: ', formatBytes($sharedMemory), PHP_EOL;
echo 'میانگین به‌ازای هر مارکر: ', number_format($sharedMemory / MARKER_COUNT), ' بایت', PHP_EOL;
echo 'شیءِ یکتای استایل در کل حافظه: ', $factory->uniqueCount(), ' عدد برای ',
    number_format($factory->requests), ' درخواست', PHP_EOL;

// ════════ مقایسه ════════
$saved = $naiveMemory - $sharedMemory;
$percent = $naiveMemory > 0 ? round($saved / $naiveMemory * 100, 1) : 0.0;

echo PHP_EOL, '══════ ۳) مقایسه‌ی صادقانه ══════', PHP_EOL;
echo 'بدون اشتراک:  ', formatBytes($naiveMemory), PHP_EOL;
echo 'با اشتراک:    ', formatBytes($sharedMemory), PHP_EOL;
echo 'صرفه‌جویی: ', formatBytes(max($saved, 0)), " ({$percent}٪ کمتر)", PHP_EOL;
echo '⚠️ این اعداد تقریبی‌اند (به نسخه‌ی PHP و سخت‌افزار بستگی دارند)؛ آنچه مهم است نسبت است:', PHP_EOL;
echo '  هر مارکرِ بدونِ اشتراک، علاوه بر خودش، یک شیءِ استایل کامل + اسپرایتِ تکراری ۳۸۴ بایتی می‌سازد؛', PHP_EOL;
echo '  در حالتِ اشتراکی، ۴ اسپرایت در کل نقشه وجود دارد و هر مارکر فقط دو عددِ مختصات دارد.', PHP_EOL;
echo '  اگر اسپرایت واقعی (بیت‌مپ چندکیلوبایتی) باشد، اختلاف چند برابر بزرگ‌تر می‌شود.', PHP_EOL;

echo PHP_EOL, '── آمار نقشه‌ی اشتراکی (شمارش از روی شیءِ مشترک) ──', PHP_EOL;
foreach ($sharedMap->countByType() as $label => $count) {
    echo '  • ', $label, ': ', number_format($count), ' مارکر', PHP_EOL;
}
echo '✔ همان رندر و همان رفتار؛ فقط با کسری از حافظه — این کارِ Flyweight است.', PHP_EOL;
