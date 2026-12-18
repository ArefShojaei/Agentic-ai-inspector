<?php

declare(strict_types=1);

/**
 * نقطه‌ی ورود — فروشگاه کتابِ مونولیتِ ماژولار.
 *
 * پرده‌ی ۱: هر سه ماژول روشن — ثبت سفارش، قرارداد کاتالوگ، رویداد انبار.
 * پرده‌ی ۲: خاموش‌کردن Inventory — سفارش‌ها ثبت می‌شوند، رویدادها منتشر ولی مشترکی نیست.
 * پرده‌ی ۳: خاموش‌کردن Catalog — ثبت سفارش خطای واضح می‌دهد؛ ولی خواندن سفارش‌ها سالم است.
 * پرده‌ی ۴: روشن‌کردن دوباره — همه‌چیز بدون ری‌استارت برمی‌گردد.
 */

require_once __DIR__ . '/bootstrap.php';

use Modular\Modules\Catalog\CatalogModule;
use Modular\Modules\Catalog\Api\CatalogApi;
use Modular\Modules\Inventory\Api\InventoryApi;
use Modular\Modules\Inventory\InventoryModule;
use Modular\Modules\Orders\Api\OrdersApi;
use Modular\Modules\Orders\OrdersModule;
use Modular\Shared\ModuleDisabledException;
use Modular\Shared\ModuleRegistry;

echo '══════════════════════════════════════════════════════' . PHP_EOL;
echo ' 🧱 مونولیت ماژولار: کاتالوگ + سفارش + انبار' . PHP_EOL;
echo '══════════════════════════════════════════════════════' . PHP_EOL;

// ════════ سیم‌کشی: ModuleRegistry — ترکیب‌گر ماژول‌ها ════════
$registry = new ModuleRegistry();
$registry->register(new CatalogModule());
$registry->register(new OrdersModule());
$registry->register(new InventoryModule());
$registry->boot();

$orders = $registry->contract(OrdersApi::class);
$catalog = $registry->contract(CatalogApi::class);
$inventory = $registry->contract(InventoryApi::class);

function printModules(ModuleRegistry $registry): void
{
    foreach ($registry->status() as $name => $enabled) {
        echo '   • ' . str_pad($name, 10) . ($enabled ? '✅ فعال' : '⛔ غیرفعال') . PHP_EOL;
    }
}

// ════════ پرده‌ی ۱: هر سه ماژول روشن ════════
echo PHP_EOL . '── پرده‌ی ۱: هر سه ماژول روشن ' . str_repeat('─', 25) . PHP_EOL;
printModules($registry);

echo PHP_EOL . '📚 کاتالوگ (قرارداد CatalogApi):' . PHP_EOL;
foreach ($catalog->allBooks() as $book) {
    echo "   {$book->id}. {$book->title} — " . number_format($book->price) . ' تومان' . PHP_EOL;
}

echo PHP_EOL . '→ ثبت دو سفارش از طریق OrdersApi:' . PHP_EOL;
$id1 = $orders->placeOrder('مهدی', [1 => 1, 2 => 2]);
echo "   ✅ {$id1} برای «مهدی»" . PHP_EOL;
$id2 = $orders->placeOrder('سارا', [3 => 1]);
echo "   ✅ {$id2} برای «سارا»" . PHP_EOL;

echo '→ موجودی انبار پس از رویدادها (قرارداد InventoryApi):' . PHP_EOL;
foreach ($inventory->allStocks() as $bookId => $stock) {
    echo "   کتاب {$bookId}: {$stock}" . PHP_EOL;
}

// ════════ پرده‌ی ۲: خاموش‌کردن انبار ════════
echo PHP_EOL . '── پرده‌ی ۲: خاموش‌کردن ماژول انبار ' . str_repeat('─', 20) . PHP_EOL;
$registry->disable('inventory');
echo '→ کارفرما می‌گوید: «انبار داره بازطراحی میشه؛ موقتا بستیمش»' . PHP_EOL;
printModules($registry);

$id3 = $orders->placeOrder('لیلا', [2 => 1]);
echo "→ سفارش {$id3} برای «لیلا» بدون مشکل ثبت شد" . PHP_EOL;
echo "→ رویداد «سفارش ثبت شد» منتشر شد ولی ماژولِ خاموش مشترکش را اجرا نکرد" . PHP_EOL;
echo "→ موجودی کتاب ۲ هنوز {$inventory->stockOf(2)} است — سفارش‌ها و کاتالوگ سالم‌اند." . PHP_EOL;

// ════════ پرده‌ی ۳: خاموش‌کردن کاتالوگ ════════
echo PHP_EOL . '── پرده‌ی ۳: خاموش‌کردن ماژول کاتالوگ ' . str_repeat('─', 17) . PHP_EOL;
$registry->disable('catalog');
printModules($registry);

try {
    $orders->placeOrder('رضا', [1 => 1]);
} catch (ModuleDisabledException $e) {
    echo "→ ثبت سفارش با خطای واضح رد شد: {$e->getMessage()}" . PHP_EOL;
}
echo '→ ولی خواندنِ ماژول سفارش‌ها همچنان کار می‌کند:' . PHP_EOL;
foreach ($orders->listOrders() as $summary) {
    echo "   {$summary->orderId} | {$summary->customer} | {$summary->itemCount} کتاب | "
        . number_format($summary->total) . ' تومان' . PHP_EOL;
}

// ════════ پرده‌ی ۴: روشن‌کردن دوباره‌ی انبار ════════
echo PHP_EOL . '── پرده‌ی ۴: روشن‌کردن دوباره‌ی انبار و کاتالوگ ' . str_repeat('─', 8) . PHP_EOL;
$registry->enable('inventory');
$registry->enable('catalog');
$id4 = $orders->placeOrder('رضا', [1 => 2]);
echo "→ سفارش {$id4} ثبت شد و این‌بار انبار هم مشترکش را اجرا کرد:" . PHP_EOL;
echo "→ موجودی کتاب ۱: {$inventory->stockOf(1)}" . PHP_EOL;

echo PHP_EOL . '✅ نتیجه: ماژول‌ها فقط از طریق قرارداد (Api) و رویداد حرف می‌زنند؛' . PHP_EOL
    . '   خاموش‌شدنِ یکی، بقیه را نمی‌اندازد — چون وابستگیِ مستقیمی وجود ندارد.' . PHP_EOL
    . '   همین مرزها فردا مرزهای microservice می‌شوند: هر ماژول یک سرویسِ جدا.' . PHP_EOL;
