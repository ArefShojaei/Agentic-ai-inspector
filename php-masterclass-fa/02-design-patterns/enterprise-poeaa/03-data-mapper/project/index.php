<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: موجودیت سفارش با OrderMapper روی دو جدول orders و order_items.
 * اجرا: /home/z/tools/php project/index.php
 */

spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/src/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

$db = new InMemoryDatabase();
$db->createTable('orders');
$db->createTable('order_items');
$mapper = new OrderMapper($db);

echo "=== الگوی Data Mapper — موجودیت Order با OrderMapper ===\n\n";

// ۱) ساخت موجودیتِ خالص — هیچ ردپایی از ذخیره‌سازی ندارد
echo "۱) ساخت سفارش در حافظه (هنوز هیچ جدولی در کار نیست):\n";
$order = Order::place('سارا محمدی');
$order->addItem('کتاب الگوهای طراحی', 2, 450_000.0);
$order->addItem('ماوس گیمینگ', 1, 1_800_000.0);
printf("   مشتری: %s | وضعیت: %s | جمع: %s تومان\n\n", $order->customer(), $order->status(), number_format($order->total(), 0, '.', ','));

// ۲) ذخیره از طریق Mapper — نه از طریق خودِ شیء
echo "۲) ذخیره با \$mapper->save(\$order):\n";
$mapper->save($order);
echo "   شناسه‌ی تخصیص‌یافته به موجودیت: {$order->id()}\n";
echo "   رکوردهای orders: " . count($db->select('orders')) . " | رکوردهای order_items: " . count($db->select('order_items')) . "\n\n";

// ۳) خواندن: Mapper دو جدول را خوانده و یک موجودیت کامل بازسازی می‌کند
echo "۳) خواندن با \$mapper->find(1) — بازسازی از دو جدول:\n";
$loaded = $mapper->find(1);
printf("   مشتری: %s | اقلام: %d | جمع: %s تومان\n", $loaded->customer(), count($loaded->items()), number_format($loaded->total(), 0, '.', ','));
echo "   وضعیت فعلی: {$loaded->status()}\n\n";

// ۴) تغییر دامنه + ذخیره‌ی مجدد
echo "۴) markPaid() روی دامنه و دوباره save():\n";
$loaded->markPaid();
$mapper->save($loaded);
echo "   وضعیت در دیتابیس: " . $mapper->find(1)?->status() . "\n\n";

// ۵) قانون دامنه مستقل از دیتابیس
echo "۵) قانون دامنه: سفارش خالی قابل پرداخت نیست — حتی بدون هیچ دیتابیسی:\n";
try {
    Order::place('رضا کریمی')->markPaid();
} catch (DomainException $e) {
    echo "   استثنا گرفت: {$e->getMessage()}\n";
}

echo "\n۶) مقایسه‌ی فراخوانی با Active Record:\n";
echo "   Active Record:  \$order->save();      // خودِ شیء ذخیره می‌کند\n";
echo "   Data Mapper:    \$mapper->save(\$order); // شیءِ ذخیره‌سازی جدا است\n";
echo "   در کلاس Order جست‌وجو کنید: هیچ save/find/insert پیدا نمی‌کنید!\n";
