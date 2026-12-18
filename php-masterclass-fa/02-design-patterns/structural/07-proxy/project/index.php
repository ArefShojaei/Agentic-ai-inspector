<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: سه پراکسی کنار هم — تنبل، کش‌کننده، نگهبان.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/LazyImageProxy.php';
require_once __DIR__ . '/CachedWeatherProxy.php';
require_once __DIR__ . '/AccessProxy.php';

/** میلی‌ثانیه‌های گذشته بین دو نقطه */
function elapsedMs(float $startNanoseconds): int
{
    return (int) round((hrtime(true) - $startNanoseconds) / 1e6);
}

echo '══════ ۱) LazyImageProxy — تصویر سنگین فقط هنگامِ رندر لود می‌شود ══════', PHP_EOL;
$before = memory_get_usage();
$avatar = new LazyImageProxy('avatar-heidi.png');
echo 'ساختِ پراکسی آنی بود — تصویر هنوز لود نشده: ', $avatar->isLoaded() ? 'بله' : 'خیر', PHP_EOL;
echo 'حافظه‌ی مصرفی تا اینجا: ', number_format(memory_get_usage() - $before), ' بایت', PHP_EOL;

echo $avatar->render(), PHP_EOL;
echo 'بعد از اولین رندر: ', $avatar->isLoaded() ? 'لود شده' : 'هنوز نه',
    ' — حافظه: ', number_format(memory_get_usage() - $before), ' بایت', PHP_EOL;

echo $avatar->render(), PHP_EOL;
echo 'تعداد بارگذاریِ واقعی HeavyImage بعد از دو رندر: ', HeavyImage::$loads,
    ' (رندر دوم از همان شیءِ قبلی؛ بارگذاریِ دوباره‌ای رخ نداد)', PHP_EOL;

echo PHP_EOL, '══════ ۲) CachedWeatherProxy — تأخیر مصنوعی + کش + شمارش تماس ══════', PHP_EOL;
$remote = new SlowWeatherService();
$weather = new CachedWeatherProxy($remote);

$t = hrtime(true);
echo $weather->forecast('تهران'), ' — ', elapsedMs($t), 'ms', PHP_EOL;

$t = hrtime(true);
echo $weather->forecast('تهران'), ' — ', elapsedMs($t), 'ms (سرویس واقعی صدا زده نشد)', PHP_EOL;

$t = hrtime(true);
echo $weather->forecast('مشهد'), ' — ', elapsedMs($t), 'ms', PHP_EOL;

echo 'تعداد تماس‌های واقعی با سرویسِ کند برای ۳ درخواست: ', $remote->calls,
    ' (بدون کش ۳ تماس و حدود ۹۰۰ms صرف می‌شد)', PHP_EOL;

echo PHP_EOL, '══════ ۳) AccessProxy — نقش‌ها: admin / editor / viewer ══════', PHP_EOL;
$repository = new InMemoryReportRepository();

$users = [
    'مریم (viewer)' => new AccessProxy($repository, Role::Viewer),
    'سامان (editor)' => new AccessProxy($repository, Role::Editor),
    'نگار (admin)' => new AccessProxy($repository, Role::Admin),
];

foreach ($users as $user => $proxy) {
    echo '── ', $user, ' ──', PHP_EOL;
    echo '  • خواندن r-101: ', $proxy->get('r-101'), PHP_EOL;
    echo '  • انتشار r-205: ', $proxy->publish('r-205', 'گزارش آبان'), PHP_EOL;
    echo '  • حذف r-101:   ', $proxy->delete('r-101'), PHP_EOL;
}

echo PHP_EOL, '✔ هر سه پراکسی اینترفیسِ شیءِ اصلی را پیاده می‌کنند؛ مشتی کدِ مشتری فرقی بین اصلی و جانشین نمی‌گذارد —', PHP_EOL;
echo '  ولی تنبلی، کش و کنترل دسترسی بی‌آنکه شیء اصلی خبردار شود انجام شد.', PHP_EOL;
