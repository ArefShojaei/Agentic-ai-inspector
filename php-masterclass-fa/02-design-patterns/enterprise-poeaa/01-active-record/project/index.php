<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: مدل Product با سبک Active Record روی دیتابیس درون‌حافظه.
 * اجرا: /home/z/tools/php project/index.php
 */

// بارگذاری خودکار کلاس‌های پوشه‌ی src
spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/src/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

// ---------- آماده‌سازی ----------
$db = new InMemoryDatabase();
$db->createTable('products');
Product::useDatabase($db);

echo "=== الگوی Active Record — مدل محصول ===\n\n";

// ۱) ساخت و ذخیره: خودِ شیء خودش را ذخیره می‌کند
echo "۱) ثبت سه محصول جدید با save():\n";
(new Product('لپ‌تاپ لنوو', 48_500_000.0, 4))->save();
(new Product('ماوس بی‌سیم', 850_000.0, 25))->save();
(new Product('کیبورد مکانیکی', 3_200_000.0, 12))->save();
echo "   تعداد رکوردهای جدول بعد از ثبت: " . count(Product::all()) . "\n\n";

// ۲) خواندن: find با شناسه
echo "۲) Product::find(2) — خواندن مستقیم از مدل:\n";
$mouse = Product::find(2);
echo "   یافت شد: {$mouse->name} | قیمت: " . number_format($mouse->price) . " تومان | موجودی: {$mouse->stock}\n\n";

// ۳) به‌روزرسانی: تغییر صفت و دوباره save()
echo "۳) تغییر قیمت ماوس و save() دوباره:\n";
$mouse->price = 920_000.0;
$mouse->save();
$again = Product::find(2);
echo "   قیمت جدید بعد از ذخیره: " . number_format($again->price) . " تومان\n\n";

// ۴) فیلتر با where
echo "۴) Product::where('stock', '>', 5) — محصولات با موجودی بالای ۵:\n";
foreach (Product::where('stock', '>', 5) as $p) {
    echo "   - {$p->name} (موجودی: {$p->stock})\n";
}
echo "\n";

// ۵) حذف
echo "۵) حذف لپ‌تاپ با delete():\n";
Product::find(1)?->delete();
echo "   تعداد رکوردها بعد از حذف: " . count(Product::all()) . "\n\n";

// ۶) کوئری‌هایی که مدل اجرا کرد
echo "۶) لاگ کوئری‌های اجراشده توسط خودِ مدل:\n";
foreach ($db->queryLog() as $i => $sql) {
    echo '   ' . str_pad((string) ($i + 1), 2, ' ', STR_PAD_LEFT) . ". {$sql}\n";
}
echo "\nکل کوئری‌ها: {$db->queryCount()}\n";

echo "\n--- نکته ---\n";
echo "همه‌ی این کارها را خودِ شیء Product انجام داد؛ نه Controller و نه هیچ کلاس دیگری\n";
echo "دست به SQL نزد. ساده و سریع... اما دامنه (Product) حالا به جدول و کوئری گره خورده است.\n";
