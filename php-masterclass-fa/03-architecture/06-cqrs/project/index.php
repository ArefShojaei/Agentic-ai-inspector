<?php

declare(strict_types=1);

/**
 * نقطه‌ی ورود — تابلو سفارش‌ها با CQRS.
 *
 *   Write side: PlaceOrderHandler + CancelOrderHandler → EventStore
 *   Read side:  OrderListView (پروجکشن) که از رویدادها بازسازی می‌شود
 *   باس: QueuedBus — شبیه‌سازی صف، برای دیدن هزینه‌ی consistency نهایی
 */

require_once __DIR__ . '/bootstrap.php';

use Cqrs\Bus\QueuedBus;
use Cqrs\Domain\OrderCancelled;
use Cqrs\Domain\OrderPlaced;
use Cqrs\ReadSide\OrderListView;
use Cqrs\WriteSide\CancelOrderCommand;
use Cqrs\WriteSide\CancelOrderHandler;
use Cqrs\WriteSide\EventStore;
use Cqrs\WriteSide\PlaceOrderCommand;
use Cqrs\WriteSide\PlaceOrderHandler;

echo '══════════════════════════════════════════════════════' . PHP_EOL;
echo ' 📊 تابلو سفارش‌ها با CQRS (نوشتن و خواندن جدا)' . PHP_EOL;
echo '══════════════════════════════════════════════════════' . PHP_EOL;

// ════════ سیم‌کشی: مخزن رویداد + باس صف‌شده + پروجکشن ════════
$store = new EventStore();
$bus = new QueuedBus();
$view = new OrderListView();

// سمت خواندن: مشترکِ رویدادها — هر رویداد، ردیف تابلو را جلو می‌برد
$bus->subscribe(OrderPlaced::class, [$view, 'applyOrderPlaced']);
$bus->subscribe(OrderCancelled::class, [$view, 'applyOrderCancelled']);

$placeOrder = new PlaceOrderHandler($store, $bus);
$cancelOrder = new CancelOrderHandler($store, $bus);

// ════════ پرده‌ی ۱: نوشتن — سه سفارش ════════
echo PHP_EOL . '── پرده‌ی ۱: Write side — ثبت سه سفارش ' . str_repeat('─', 21) . PHP_EOL;
$id1 = $placeOrder->handle(new PlaceOrderCommand('مهدی', [1 => 1, 2 => 2]));
$id2 = $placeOrder->handle(new PlaceOrderCommand('سارا', [3 => 1]));
$id3 = $placeOrder->handle(new PlaceOrderCommand('لیلا', [2 => 3]));
echo "→ فرمان‌ها اجرا شدند: {$id1}، {$id2}، {$id3}" . PHP_EOL;
echo "→ رویدادها در EventStore: " . count($store->all()) . ' رویداد' . PHP_EOL;

// ════════ پرده‌ی ۲: هزینه‌ی consistency نهایی ════════
echo PHP_EOL . '── پرده‌ی ۲: صف هنوز تخلیه نشده! (consistency نهایی) ' . str_repeat('─', 5) . PHP_EOL;
echo "→ رویدادهای در صف مانده: {$bus->pendingCount()} — پروجکشن تابلو هنوز این سفارش‌ها را نمی‌بیند." . PHP_EOL;
echo PHP_EOL . $view->render();
echo '⚠️ تابلو خالی است چون باس صفی است و worker هنوز flush نزده — همین تأخیر در دنیای واقعی،' . PHP_EOL
    . '   با صف RabbitMQ و دو سرویس جدا، ممکن است چند ثانیه باشد: پنل باید با آن زندگی کند.' . PHP_EOL;

echo PHP_EOL . '→ اجرای worker: bus->flush()' . PHP_EOL;
$bus->flush();
echo PHP_EOL . $view->render();

// ════════ پرده‌ی ۳: لغو و دوباره flush ════════
echo '── پرده‌ی ۳: لغو یک سفارش + تخلیه‌ی صف ' . str_repeat('─', 24) . PHP_EOL;
$cancelOrder->handle(new CancelOrderCommand($id2, 'درخواست مشتری'));
try {
    // لغوی دوموم باید توسط سمت نوشتن رد شود — خطای دامنه، نه Fatal
    $cancelOrder->handle(new CancelOrderCommand($id2, 'تلاش دوباره'));
} catch (RuntimeException $e) {
    echo "→ سمت نوشتن فرمان را رد کرد: {$e->getMessage()}" . PHP_EOL;
}
$bus->flush();
echo PHP_EOL . $view->render();

// ════════ پرده‌ی ۴: چرا مدل خواندنی سریع است؟ ════════
echo '── پرده‌ی ۴: کوئری روی مدل خواندنی ' . str_repeat('─', 30) . PHP_EOL;
echo "→ «درآمد سفارش‌های فعال چقدر است؟» = {$view->activeRevenue()} تومان" . PHP_EOL;
echo '  سمت خواندن برای پاسخ، فقط یک loop روی آرایه‌ی مسطح را می‌چرخاند؛' . PHP_EOL
    . '  نه join می‌زند نه aggregate — چون هنگام نوشتن، این عددِ سخت را قبلا پرداخته‌ایم.' . PHP_EOL;

// ════════ پرده‌ی ۵: بازسازی پروجکشن از تاریخ رویدادها (CQRS + ES) ════════
echo PHP_EOL . '── پرده‌ی ۵: rebuild تابلو از EventStore (replay) ' . str_repeat('─', 10) . PHP_EOL;
$freshView = new OrderListView();
$freshBus = new Cqrs\Bus\InMemoryBus();
$freshBus->subscribe(OrderPlaced::class, [$freshView, 'applyOrderPlaced']);
$freshBus->subscribe(OrderCancelled::class, [$freshView, 'applyOrderCancelled']);
$store->replayTo($freshBus);
echo '→ پروجکشن نو از صفر با بازپخش ' . count($store->all()) . ' رویداد ساخته شد:' . PHP_EOL . PHP_EOL;
echo $freshView->render();
echo '✅ نتیجه: تابلو دقیقا بازتولید شد — رویدادها حافظه‌ی سیستم‌اند و هر مدل خواندنی' . PHP_EOL
    . '   قابل حذف و بازسازی است؛ این همان قدرت ترکیب CQRS با Event Sourcing است.' . PHP_EOL;
