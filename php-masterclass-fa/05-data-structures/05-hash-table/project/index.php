<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: کش درون‌حافظه با TTL + محدودیت تعداد با LRU + گزارش eviction ها
 * ساعتِ تزریق‌شده (callable) زمان را قطعی می‌کند تا نتیجه قابل assert باشد.
 * اجرا:  php project/index.php
 */

require_once __DIR__ . '/../src/HashTable.php';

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
echo '  کش درون‌حافظه با TTL و سیاست LRU' . PHP_EOL;
echo str_repeat('=', 62) . PHP_EOL . PHP_EOL;

// ================= ۱) هش‌تیبل خام: برخورد و rehash =================
echo '۱) هش‌تیبل دست‌ساز — برخورد و rehash:' . PHP_EOL;

$table = new HashTable(bucketCount: 4);
$table->set('user:1', 'علی');
$table->set('user:2', 'سارا');
$table->set('user:3', 'رضا');
echo '   بعد از ۳ کلید: سطل‌ها = [' . implode(', ', $table->bucketSizes())
    . ']، ضریب بار: ' . number_format($table->loadFactor(), 2) . PHP_EOL;

$table->set('user:4', 'مریم'); // ضریب بار ۱٫۰۰ → rehash به ۸ سطل
echo "   بعد از کلید چهارم: rehash → {$table->bucketCount()} سطل (تعداد rehash: {$table->resizes})" . PHP_EOL;
echo '   توزیع جدید: [' . implode(', ', $table->bucketSizes()) . ']' . PHP_EOL;

check('مقدار user:2', $table->get('user:2'), 'سارا');
check('has برای کلید غایب', $table->has('user:99'), false);
check('تعداد عناصر', $table->count(), 4);
$table->delete('user:3');
check('حذف user:3', $table->has('user:3'), false);
check('بقیه سالم ماندند', $table->get('user:4'), 'مریم');

// ================= ۲) کش LRU با TTL =================
echo PHP_EOL . '۲) کش LRU با TTL (ساعتِ تزریقی — زمانِ قطعی):' . PHP_EOL;

$now = 1_000; // ثانیه‌ی مبنا
$clock = function () use (&$now): int {
    return $now;
};

$cache = new LruCache(capacity: 3, clock: $clock);

$cache->put('profile:ali', ['name' => 'علی', 'role' => 'ادمین'], ttl: 60);
$cache->put('profile:sara', ['name' => 'سارا', 'role' => 'نویسنده'], ttl: 60);
$cache->put('profile:reza', ['name' => 'رضا', 'role' => 'خواننده'], ttl: 60);

echo '   وضعیت کش (MRU → LRU): [' . implode(', ', $cache->keys()) . ']' . PHP_EOL;
check('۳ ورودی در کش', $cache->count(), 3);

// رضا تازه‌ترین درج است (MRU) و علی قدیمی‌ترین (LRU).
// با دسترسی به «علی»، او MRU می‌شود؛ حالا «سارا» کمترین استفاده‌ی اخیر (LRU) است
// و با پر شدن ظرفیت باید او اخراج شود.
$cache->get('profile:ali');
$cache->put('profile:maryam', ['name' => 'مریم', 'role' => 'خواننده'], ttl: 60);

echo '   بعد از دسترسی به «علی» و درج «مریم» (ظرفیت ۳): '
    . '[' . implode(', ', $cache->keys()) . ']' . PHP_EOL;
check('سارا اخراج شد (LRU)', $cache->get('profile:sara'), null);
check('علی باقی ماند', $cache->get('profile:ali')['name'], 'علی');

// ۶۱ ثانیه بگذرد — هر سه ورودیِ باقی‌مانده TTL ۶۰ ثانیه‌ای دارند و منقضی می‌شوند
$now += 61;
echo '   ⏩ ۶۱ ثانیه جلو رفتیم (همه‌ی TTL ۶۰ ثانیه‌ای‌ها منقضی شدند)' . PHP_EOL;
check('profile:ali منقضی شد', $cache->get('profile:ali'), null);
check('profile:maryam منقضی شد', $cache->get('profile:maryam'), null);
check('profile:reza منقضی شد', $cache->get('profile:reza'), null);
check('کش خالی شد', $cache->count(), 0);

// ================= ۳) گزارش eviction ها =================
echo PHP_EOL . '۳) گزارش اخراج‌ها:' . PHP_EOL;
foreach ($cache->evictions() as $e) {
    echo '   ✖ ' . $e['key'] . ' → دلیل: ' . ($e['reason'] === 'lru' ? 'ظرفیت (LRU)' : 'انقضای TTL') . PHP_EOL;
}
$reasons = array_map(static fn (array $e): string => $e['reason'], $cache->evictions());
check('یک اخراجِ LRU', count(array_keys($reasons, 'lru', true)), 1);
check('سه اخراجِ TTL', count(array_keys($reasons, 'expired', true)), 3);

echo PHP_EOL . str_repeat('=', 62) . PHP_EOL;
echo 'نتیجه: get و put کش LRU هر دو O(1) هستند چون «پیدا کردن» را' . PHP_EOL;
echo 'هش‌تیبل و «جابه‌جایی» را لیست دوطرفه انجام می‌دهد.' . PHP_EOL;
