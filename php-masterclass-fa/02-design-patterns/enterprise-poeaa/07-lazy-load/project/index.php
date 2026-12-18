<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: لیست سفارش‌ها که مشتری و اقلام فقط با اولین دسترسی لود می‌شوند.
 * تعداد کوئری‌ها را مرحله‌به‌مرحله می‌شماریم تا Lazy Load را «ببینیم».
 * اجرا: /home/z/tools/php project/index.php
 */

spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/src/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

$db = new InMemoryDatabase();
foreach (['customers', 'orders', 'order_items'] as $table) {
    $db->createTable($table);
}

// ---------- داده‌ی اولیه ----------
$db->insert('customers', ['name' => 'سارا محمدی', 'email' => 'sara@example.com']);
$db->insert('customers', ['name' => 'رضا کریمی', 'email' => 'reza@example.com']);
$db->insert('customers', ['name' => 'مینا تهرانی', 'email' => 'mina@example.com']);

$db->insert('orders', ['customer_id' => 1, 'status' => 'paid', 'placed_at' => '1403-09-01']);
$db->insert('orders', ['customer_id' => 2, 'status' => 'new', 'placed_at' => '1403-09-02']);
$db->insert('orders', ['customer_id' => 3, 'status' => 'shipped', 'placed_at' => '1403-09-03']);

$db->insert('order_items', ['order_id' => 1, 'name' => 'کتاب POEAA', 'price' => 450_000.0]);
$db->insert('order_items', ['order_id' => 1, 'name' => 'کتاب Refactoring', 'price' => 520_000.0]);
$db->insert('order_items', ['order_id' => 2, 'name' => 'ماوس بی‌سیم', 'price' => 850_000.0]);
$db->insert('order_items', ['order_id' => 3, 'name' => 'کیبورد مکانیکی', 'price' => 3_200_000.0]);

$db->resetLog();
$mappers = new OrderMapper($db, new CustomerMapper($db));

echo "=== الگوی Lazy Load — بارگذاری فقط هنگام نیاز ===\n\n";

// ۱) فقط لیست سفارش‌ها — بدون دسترسی به مشتری/اقلام
echo "۱) خواندن لیست سفارش‌ها (فقط اطلاعات خود سفارش):\n";
$orders = $mappers->findAll();
foreach ($orders as $order) {
    echo "   سفارش {$order->id} | {$order->status()} | تاریخ: {$order->placedAt()}\n";
}
echo "   کوئری‌ها تا اینجا: {$db->queryCount()} (فقط یک SELECT برای خود سفارش‌ها)\n\n";

// ۲) دسترسی به مشتری سفارش اول — اولین دسترسی = یک کوئری
$first = $orders[0];
echo "۲) دسترسی به مشتری سفارش ۱ (Value Holder):\n";
echo "   مشتری: {$first->customer()->name()}\n";
$afterFirst = $db->queryCount();
echo "   کوئری‌ها بعد از اولین دسترسی: {$afterFirst} (یک SELECT برای مشتری)\n";
echo "   دوباره همان دسترسی: {$first->customer()->name()} → کوئری‌ها هنوز: {$db->queryCount()} (بدون کوئری جدید)\n\n";

// ۳) اقلام سفارش ۲ — Lazy Initialization
$second = $orders[1];
echo "۳) اقلام سفارش ۲ (Lazy Initialization):\n";
foreach ($second->items() as $item) {
    echo "   - {$item['name']}: " . number_format($item['price']) . " تومان\n";
}
echo "   کوئری‌ها: {$db->queryCount()} (یک SELECT برای اقلام)\n";
echo "   جمع سفارش دوباره: " . number_format($second->total()) . " تومان → کوئری‌ها: {$db->queryCount()} (اقلام کش شده‌اند)\n\n";

// ۴) مشتری سفارش ۳ — Virtual Proxy
$third = $orders[2];
echo "۴) مشتری سفارش ۳ (Virtual Proxy):\n";
echo "   هنوز هیچ کوئریِ اضافه‌ای نزده (کوئری‌ها: {$db->queryCount()})\n";
echo "   ایمیل مشتری: {$third->customer()->email()}\n";
echo "   کوئری‌ها بعد از اولین فراخوانی متد Proxy: {$db->queryCount()}\n\n";

// ۵) جمع‌بندی
echo "۵) لاگ کامل کوئری‌های کل سناریو:\n";
foreach ($db->queryLog() as $i => $sql) {
    echo '   ' . str_pad((string) ($i + 1), 2, ' ', STR_PAD_LEFT) . ". {$sql}\n";
}
$total = $db->queryCount();
echo "\nکل: {$total} کوئری — اگر eager بود: 1 (سفارش‌ها) + 3 (مشتری‌ها) + 3 (اقلام) = 7 کوئری.\n";
echo "Lazy Load فقط داده‌ای را گرفت که واقعاً مصرف شد.\n";
