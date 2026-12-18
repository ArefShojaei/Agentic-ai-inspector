<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: use-case «ثبت سفارش» پشت یک OrderService.
 * Controller فقط صدا می‌زند؛ اعتبارسنجی، موجودی، پرداخت و رویداد همه در سرویس.
 * اجرا: /home/z/tools/php project/index.php
 */

spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/src/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

// ---------- سیم‌کشی (Composition Root) ----------
$db = new InMemoryDatabase();
$db->createTable('products');
$db->createTable('orders');
$db->insert('products', ['name' => 'کتاب POEAA', 'price' => 450_000.0, 'stock' => 5]);
$db->insert('products', ['name' => 'لپ‌تاپ گیمینگ', 'price' => 95_000_000.0, 'stock' => 2]);

$events = new EventBus();
$events->on('order.placed', static function (OrderPlaced $e): void {
    $total = number_format($e->total, 0, '.', ',');
    echo "        [رویداد] سفارش {$e->orderId} برای {$e->customer} به مبلغ {$total} تومان → ایمیل/گزارش ارسال شد\n";
});

$service = new OrderService(
    new ProductRepository($db),
    new FakePaymentGateway(),
    $db,
    $events,
);
$controller = new OrderController($service);

echo "=== الگوی Service Layer — ثبت سفارش از Controller لاغر ===\n\n";

echo "۱) درخواست موفق — «سفارش ۲ عدد کتاب»:\n";
echo '   پاسخ: ' . $controller->store('سارا محمدی', 1, 2) . "\n";
echo "   موجودی کتاب بعد از سفارش: " . $db->selectById('products', 1)['stock'] . "\n\n";

echo "۲) موجودی ناکافی — «سفارش ۹ کتاب» (فقط ۳ تا مانده):\n";
echo '   پاسخ: ' . $controller->store('رضا کریمی', 1, 9) . "\n";
echo "   موجودی کتاب دست‌نخورده: " . $db->selectById('products', 1)['stock'] . "\n\n";

echo "۳) خطای پرداخت — «سفارش ۱ لپ‌تاپ» (مبلغ بالای سقف بانک):\n";
echo '   پاسخ: ' . $controller->store('مینا تهرانی', 2, 1) . "\n";
echo "   موجودی لپ‌تاپ دست‌نخورده: " . $db->selectById('products', 2)['stock'] . "\n\n";

echo "۴) رکوردهای جدول orders:\n";
foreach ($db->select('orders') as $order) {
    $total = number_format((float) $order['total'], 0, '.', ',');
    echo "   سفارش {$order['id']} | {$order['customer']} | {$order['qty']}× | {$total} تومان | {$order['trx']}\n";
}

echo "\nنتیجه: سه درخواست به یک Controller لاغر رفت؛ تمام منطق (اعتبارسنجی، موجودی،\n";
echo "پرداخت، رویداد) در OrderService است — قابل استفاده مجدد از API، CLI یا صف.\n";
