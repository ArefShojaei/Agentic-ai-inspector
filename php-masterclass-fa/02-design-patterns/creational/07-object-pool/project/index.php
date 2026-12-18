<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: استخر اتصال‌های دیتابیس شبیه‌سازی‌شده
 * ۱۰ درخواست صفحه را با فقط ۳ اتصال سرو می‌کنیم و در پایان گزارش آمار می‌دهیم.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/DatabaseConnection.php';
require_once __DIR__ . '/DatabasePool.php';

/** اجرای «یک درخواست» از سایت: یک اتصال می‌گیرد، دو کوئری می‌زند، اتصال را پس می‌دهد */
function handleRequest(DatabasePool $pool, string $page): void
{
    echo "درخواست «{$page}»:", PHP_EOL;

    try {
        $connection = $pool->acquire($page);
    } catch (RuntimeException $e) {
        // همه‌ی اتصال‌ها شلوغ بود — در دنیای واقعی منتظر می‌ماندیم؛ اینجا فقط گزارش می‌دهیم
        echo '  ⏳ ', $e->getMessage(), PHP_EOL;

        return;
    }

    echo '  ', $connection->query("SELECT * FROM pages WHERE slug = '{$page}'"), PHP_EOL;
    echo '  ', $connection->query("UPDATE page_views SET hits = hits + 1 WHERE slug = '{$page}'"), PHP_EOL;

    $pool->release($connection); // بلافاصله پس می‌دهیم تا مشتری بعدی بردارد
    echo "  ↩ اتصال {$connection->id} آزاد و بازیافت شد", PHP_EOL;
}

$pool = new DatabasePool(max: 3);

echo "══════ فاز ۱: ۴ درخواست پشت‌سرهم (هر کدام اتصالش را سریع پس می‌دهد) ══════", PHP_EOL;
foreach (['home', 'products', 'about', 'contact'] as $page) {
    handleRequest($pool, $page);
}

echo PHP_EOL, "──── وضعیت استخر: آزاد = ", $pool->freeCount(), ' | شلوغ = ', $pool->inUseCount(),
' | ساخته‌شده = ', $pool->createdCount(), ' (انتظار: فقط ۱) ────', PHP_EOL;

echo PHP_EOL, "══════ فاز ۲: ۳ درخواست هم‌زمان که اتصال‌ها را نگه می‌دارند ══════", PHP_EOL;
$c1 = $pool->acquire('dashboard-1');
$c2 = $pool->acquire('dashboard-2');
$c3 = $pool->acquire('dashboard-3');
echo 'سه اتصال گرفته شد: ', $c1->id, ' و ', $c2->id, ' و ', $c3->id, PHP_EOL;
echo 'ساخته‌شده تا اینجا = ', $pool->createdCount(), ' (انتظار: ۳)', PHP_EOL;

echo PHP_EOL, "══════ فاز ۳: مشتری چهارم وقتی همه شلوغ‌اند ══════", PHP_EOL;
try {
    $pool->acquire('dashboard-4');
} catch (RuntimeException $e) {
    echo '⏳ ', $e->getMessage(), PHP_EOL;
}

echo PHP_EOL, "══════ فاز ۴: پس‌دادن تدریجی و سرو مشتریِ منتظر ══════", PHP_EOL;
$pool->release($c1);
echo 'c1 پس داده شد؛ ساخته‌شده همچنان = ', $pool->createdCount(), ' — مشتری منتظر: ',
    ($pool->popWaiting() ?? '—'), PHP_EOL;

$pool->release($c2);
$pool->release($c3);
echo 'همه پس داده شدند؛ آزاد = ', $pool->freeCount(), ' | شلوغ = ', $pool->inUseCount(), PHP_EOL;

echo PHP_EOL, "══════ فاز ۵: رگبار نهایی — ۵ درخواست سریع با استخر آماده ══════", PHP_EOL;
foreach (['blog/1', 'blog/2', 'blog/3', 'blog/4', 'blog/5'] as $page) {
    handleRequest($pool, $page);
}

echo PHP_EOL, "══════ 📊 گزارش نهایی آمار ══════", PHP_EOL;
echo 'اتصال‌های ساخته‌شده در کل اجرا: ', $pool->createdCount(), ' (سقف استخر: ۳)', PHP_EOL;
echo 'اتصال‌های آزاد فعلی: ', $pool->freeCount(), ' | در حال استفاده: ', $pool->inUseCount(), PHP_EOL;
echo '✔ ۹+ درخواست، فقط ۳ اتصالِ تازه — باقی همه بازیافت شدند.', PHP_EOL;
