<?php

declare(strict_types=1);

/**
 * نقطه‌ی ورود — فروشگاه کتابِ رویدادمحور.
 *
 * پرده‌ی ۱: باس همگام — هر ۴ مشترک همان لحظه اجرا می‌شوند.
 * پرده‌ی ۲: دردسرِ sync — خرابی ایمیل، همه‌ی زنجیره را می‌اندازد.
 * پرده‌ی ۳: باس صفی — کارهای جانبی از ثبت سفارش جدا می‌شوند + صف خطا و retry.
 * پرده‌ی ۴: رویداد انتگرال — پاکتِ JSON برای سرویس تحلیل بیرونی.
 */

require_once __DIR__ . '/bootstrap.php';

use EventDriven\Application\PlaceOrderService;
use EventDriven\Domain\Catalog;
use EventDriven\Domain\OrderRepository;
use EventDriven\Integration\IntegrationPublisher;
use EventDriven\Shared\QueuedEventBus;
use EventDriven\Shared\SyncEventBus;
use EventDriven\Subscribers\EmailSubscriber;
use EventDriven\Subscribers\InventorySubscriber;
use EventDriven\Subscribers\SearchIndexerSubscriber;
use EventDriven\Subscribers\StatsSubscriber;

echo '══════════════════════════════════════════════════════' . PHP_EOL;
echo ' 📮 فروشگاه کتاب رویدادمحور (Event-Driven)' . PHP_EOL;
echo '══════════════════════════════════════════════════════' . PHP_EOL;

// ════════ پرده‌ی ۱: باس همگام — ثبت سفارش، همه هم‌زمان خبردار می‌شوند ════════
echo PHP_EOL . '── پرده‌ی ۱: باس همگام (sync) — ثبت یک سفارش ' . str_repeat('─', 12) . PHP_EOL;

$catalog = new Catalog();
$syncBus = new SyncEventBus();

// چهار مشترکِ دامنه‌ای — به همان رویداد order.placed گوش می‌دهند
$email = new EmailSubscriber();
$inventory = new InventorySubscriber($catalog);
$stats = new StatsSubscriber();
$search = new SearchIndexerSubscriber();
$syncBus->subscribe('order.placed', [$email, 'onOrderPlaced']);
$syncBus->subscribe('order.placed', [$inventory, 'onOrderPlaced']);
$syncBus->subscribe('order.placed', [$stats, 'onOrderPlaced']);
$syncBus->subscribe('order.placed', [$search, 'onOrderPlaced']);

$syncService = new PlaceOrderService($catalog, new OrderRepository(), $syncBus);
echo "→ مشتری «مهدی» سفارش ثبت می‌کند (Clean Architecture ×1 + PHP Objects ×2)" . PHP_EOL;
$orderId1 = $syncService->place('مهدی', [1 => 1, 2 => 2]);
echo "→ سفارش {$orderId1} ثبت شد؛ هر ۴ مشترک همان لحظه اجرا شدند" . PHP_EOL;

// ════════ پرده‌ی ۲: دردسرِ sync — بدترین مشترک، همه را می‌اندازد ════════
echo PHP_EOL . '── پرده‌ی ۲: ایمیلِ خراب در حالت sync ' . str_repeat('─', 24) . PHP_EOL;
$emailBroken = new EmailSubscriber(smtpDown: true);
$syncBus2 = new SyncEventBus();
$stats2 = new StatsSubscriber();
$syncBus2->subscribe('order.placed', [$emailBroken, 'onOrderPlaced']); // اول ایمیل
$syncBus2->subscribe('order.placed', [$inventory, 'onOrderPlaced']);  // بعد بقیه
$syncBus2->subscribe('order.placed', [$stats2, 'onOrderPlaced']);
$syncService2 = new PlaceOrderService($catalog, new OrderRepository(), $syncBus2);

try {
    $syncService2->place('سارا', [3 => 1]);
} catch (RuntimeException $e) {
    echo "→ خطای ایمیل تا فراخوان بالا آمد: {$e->getMessage()}" . PHP_EOL;
}
echo '⚠️ نتیجه: سفارش در مخزن ذخیره شد ولی مشتری خطا دید؛' . PHP_EOL
    . '   انبار و آمار هم هرگز اجرا نشدند — در sync، بدترین مشترک پایداریِ همه را تعیین می‌کند.' . PHP_EOL;

// ════════ پرده‌ی ۳: باس صفی — جدا شدن کارهای جانبی از تراکنش اصلی ════════
echo PHP_EOL . '── پرده‌ی ۳: باس صفی (async) + صف خطا و retry ' . str_repeat('─', 14) . PHP_EOL;

$queuedBus = new QueuedEventBus();
$stats3 = new StatsSubscriber();
$queuedBus->subscribe('order.placed', [$emailBroken, 'onOrderPlaced']);
$queuedBus->subscribe('order.placed', [$inventory, 'onOrderPlaced']);
$queuedBus->subscribe('order.placed', [$stats3, 'onOrderPlaced']);
$queuedBus->subscribe('order.placed', [$search, 'onOrderPlaced']);
$asyncService = new PlaceOrderService($catalog, new OrderRepository(), $queuedBus, idPrefix: 'ORD-ASY');

$asyncService->place('لیلا', [2 => 1]);
$asyncService->place('رضا', [1 => 2, 3 => 1]);
echo "→ دو سفارش ثبت شد؛ رویدادهای در صف: {$queuedBus->pendingCount()} (هیچ مشترکی هنوز اجرا نشده)" . PHP_EOL;

echo PHP_EOL . '→ اجرای worker: flush()' . PHP_EOL;
$queuedBus->flush();
echo "→ صف خطا (dead-letter): {$queuedBus->deadLetterCount()} پیام — فقط ایمیل؛ انبار/آمار/جستجو سالم اجرا شدند" . PHP_EOL;

$emailBroken->repair();
echo PHP_EOL . '→ سرویس ایمیل تعمیر شد؛ تلاش دوباره فقط برای پیام‌های خطادار...' . PHP_EOL;
$retried = $queuedBus->retryDeadLetters();
echo "→ {$retried} پیام دوباره تلاش شد و این‌بار موفق بود — انبار و آمار (که سالم اجرا شده بودند) دوباره اجرا نمی‌شوند" . PHP_EOL;

// ════════ پرده‌ی ۴: رویداد انتگرال — پاکت JSON برای سرویس بیرونی ════════
echo PHP_EOL . '── پرده‌ی ۴: رویداد انتگرال (integration event) ' . str_repeat('─', 15) . PHP_EOL;
echo '→ همان OrderPlaced داخلی، به‌صورت پاکتِ عمومی برای «سرویس تحلیل» منتشر می‌شود:' . PHP_EOL;

// رویداد دامنه‌ایِ سفارش اول را دوباره می‌سازیم و به ناشر انتگرال می‌دهیم
$domainEvent = new EventDriven\Domain\OrderPlaced(
    orderId: $orderId1,
    customer: 'مهدی',
    lines: [
        ['bookId' => 1, 'title' => 'Clean Architecture', 'qty' => 1, 'price' => 620_000],
        ['bookId' => 2, 'title' => 'PHP Objects, Patterns, and Practice', 'qty' => 2, 'price' => 480_000],
    ],
    total: 1_580_000,
    occurredOn: date('Y-m-d H:i:s'),
);
$envelope = (new IntegrationPublisher())->publish($domainEvent);
echo $envelope->toJson() . PHP_EOL;

// ════════ جمع‌بندی ════════
echo PHP_EOL . '── جمع‌بندی ' . str_repeat('─', 43) . PHP_EOL;
echo '→ انبار: موجودی PHP Objects به ' . $catalog->find(2)?->stock() . ' رسید (پرده‌های ۱ و ۳)' . PHP_EOL;
echo '→ آمارِ صفی: ' . $stats3->report() . PHP_EOL;
echo '→ ایندکس جستجو: ' . count($search->indexedDocuments()) . ' سند' . PHP_EOL;
echo '✅ نتیجه: ثبت سفارش از کارهای جانبی جدا شد؛ مشترک تازه = یک subscribe جدید،' . PHP_EOL
    . '   بدون دست زدن به PlaceOrderService — این همان قدرتِ couplingِ سستِ رویدادمحور است.' . PHP_EOL;
