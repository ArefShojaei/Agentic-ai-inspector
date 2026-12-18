<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: رویدادهای سیستم فروشگاه — «سفارش ثبت شد».
 * سرویس سفارش فقط رویداد پخش می‌کند؛ ایمیل، انبار و آمار داوطلبانه گوش می‌دهند.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/OrderPlaced.php';
require_once __DIR__ . '/EmailNotificationListener.php';
require_once __DIR__ . '/WarehouseListener.php';
require_once __DIR__ . '/StatsListener.php';
require_once __DIR__ . '/EventDispatcher.php';

$dispatcher = new EventDispatcher();
$stats = new StatsListener();

// ثبت ناظران — سرویس سفارش (تولیدکننده‌ی رویداد) از این لیست بی‌خبر است
$dispatcher->listen(new EmailNotificationListener(), OrderPlaced::class);
$dispatcher->listen(new WarehouseListener(), OrderPlaced::class);
$dispatcher->listen($stats, OrderPlaced::class);

// یک ناظر «تابعی» هم با first-class callable syntax ثبت می‌کنیم
$audit = static function (OrderPlaced $event): void {
    echo "  [حسابداری] سفارش #{$event->orderId} با مبلغ "
        . number_format($event->amount) . ' تومان در دفتر ثبت شد.', PHP_EOL;
};
$dispatcher->on(OrderPlaced::class, $audit);

echo 'تعداد ناظران فعال برای OrderPlaced: ', $dispatcher->countListeners(OrderPlaced::class), PHP_EOL, PHP_EOL;

/** ثبت سفارش — تنها کارش پخش رویداد است، نه انجام کارهای جانبی */
function placeOrder(EventDispatcher $dispatcher, OrderPlaced $order): void
    {
        echo 'سفارش #', $order->orderId, ' برای «', $order->customer, '» ثبت شد (',
            $order->itemsLabel(), '):', PHP_EOL;
        $dispatcher->dispatch($order);
    }

echo '=== سفارش اول ===', PHP_EOL;
placeOrder($dispatcher, new OrderPlaced(
    orderId: 1001,
    customer: 'سارا',
    amount: 630_000,
    items: ['کتاب Clean Code', 'ماگ قهوه'],
));
echo PHP_EOL;

echo '=== سفارش دوم (یک قلم ناموجود دارد) ===', PHP_EOL;
placeOrder($dispatcher, new OrderPlaced(
    orderId: 1002,
    customer: 'علی',
    amount: 450_000,
    items: ['کتاب Clean Code', 'کابل HDMI'],
));
echo PHP_EOL;

echo '=== افزودن ناظر جدید بدون دست‌زدن به سرویس سفارش ===', PHP_EOL;
$dispatcher->on(OrderPlaced::class, static function (OrderPlaced $event): void {
    echo "  [پیامک] پیام تشکر برای {$event->customer} ارسال شد.", PHP_EOL;
});
placeOrder($dispatcher, new OrderPlaced(
    orderId: 1003,
    customer: 'مینا',
    amount: 180_000,
    items: ['ماگ قهوه'],
));
echo PHP_EOL;

echo '=== خلاصه‌ی نهایی آمار ===', PHP_EOL;
echo '  ', $stats->summary(), PHP_EOL, PHP_EOL;

echo '=== شبیه‌سازی تست: حذف همه‌ی ناظران ===', PHP_EOL;
$dispatcher->forget(OrderPlaced::class);
echo 'ناظران باقیمانده: ', $dispatcher->countListeners(OrderPlaced::class), PHP_EOL;
placeOrder($dispatcher, new OrderPlaced(
    orderId: 1004,
    customer: 'رضا',
    amount: 95_000,
    items: ['کابل HDMI'],
));
echo 'می‌بینید؟ بدون ناظر، سفارش ثبت شد ولی هیچ کار جانبی انجام نشد — همین جدایی‌اش است.', PHP_EOL;
