<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: چرخه‌ی وضعیت سفارش (Order Lifecycle).
 * در انتظار → پرداخت‌شده → ارسال‌شده → تحویل؛ و لغو از وضعیت‌های مجاز.
 * هر انتقال غیرمجاز، خطای صریح فارسی می‌دهد.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/OrderStatus.php';
require_once __DIR__ . '/InvalidTransitionException.php';
require_once __DIR__ . '/Order.php';

function line(string $text = ''): void
{
    echo $text, PHP_EOL;
}

// ---------- سفارش اول: مسیر شادی‌آمیز کامل ----------
line('=== سفارش ۱: مسیر کامل موفق ===');
$order = new Order(id: 5001, customer: 'سارا', amount: 850_000);
line("سفارش #{$order->id} برای «{$order->customer}» — وضعیت اولیه: {$order->status()->label()}");

$order->pay();
line("پرداخت انجام شد ← وضعیت: {$order->status()->label()}");

$order->ship();
line("به پست تحویل شد ← وضعیت: {$order->status()->label()}");

$order->deliver();
line("به دست مشتری رسید ← وضعیت: {$order->status()->label()}");

// بعد از تحویل، لغو ممکن نیست
try {
    $order->cancel();
} catch (InvalidTransitionException $e) {
    line('تلاش برای لغو سفارش تحویل‌شده: ');
    line('  خطا: ' . $e->getMessage());
}

line();

// ---------- سفارش دوم: لغو قبل از ارسال + بازگشت کامل وجه ----------
line('=== سفارش ۲: لغو قبل از ارسال (بازگشت کامل وجه) ===');
$order2 = new Order(id: 5002, customer: 'علی', amount: 220_000);
$order2->pay();
line("وضعیت: {$order2->status()->label()}");

$refund = $order2->refund();
line("سفارش لغو شد؛ مبلغ بازگشتی: " . number_format($refund) . ' تومان');
line("وضعیت نهایی: {$order2->status()->label()}");

line();

// ---------- سفارش سوم: انتقال غیرمجاز → خطا ----------
line('=== سفارش ۳: پرش غیرمجاز (ارسالِ سفارشی که پرداخت نشده!) ===');
$order3 = new Order(id: 5003, customer: 'مینا', amount: 95_000);
line("وضعیت اولیه: {$order3->status()->label()}");

try {
    $order3->ship(); // از Pending مستقیم به Shipped؟ ممنوع!
} catch (InvalidTransitionException $e) {
    line('  خطا: ' . $e->getMessage());
}
line("وضعیت پس از تلاش ناموفق (دست‌نخورده): {$order3->status()->label()}");

line();

// ---------- نمایش نقشه‌ی کامل چرخه ----------
line('=== نقشه‌ی کامل وضعیت‌ها ===');
foreach (OrderStatus::cases() as $status) {
    $targets = array_map(
        static fn (OrderStatus $t) => $t->label(),
        $status->allowedTransitions(),
    );
    $next = $targets === [] ? '—' : implode('، ', $targets);
    line(sprintf('  %-16s ← مجاز به رفتن به: %s', $status->label(), $next));
}
