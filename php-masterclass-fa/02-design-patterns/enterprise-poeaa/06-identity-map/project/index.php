<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: بارگذاری مکرر یک کاربر با و بدون نقشه‌ی هویت.
 * ثابت می‌کنیم با IdentityMap هر رکورد فقط یک instance در حافظه دارد (===).
 * اجرا: /home/z/tools/php project/index.php
 */

spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/src/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

$db = new InMemoryDatabase();
$db->createTable('users');

// ---------- مقداردهی اولیه ----------
$plain = new UserMapper($db); // بدون نقشه‌ی هویت
$plain->insert('سارا محمدی', 'sara@example.com');
$plain->insert('رضا کریمی', 'reza@example.com');
$db->resetLog();

echo "=== الگوی Identity Map — هر رکورد، یک شیء ===\n\n";

// ۱) بدون نقشه: دو بار خواندن = دو نمونه‌ی جدا
echo "۱) بدون IdentityMap — دو بار findById(1):\n";
$a = $plain->findById(1);
$b = $plain->findById(1);
echo '   $a === $b؟ ' . var_export($a === $b, true) . "\n";
echo "   مشکل: تغییر روی \$a روی \$b اثر ندارد → خطر ناسازگاری\n";
$a->rename('سارا (ویرایش‌شده در a)');
echo "   نام در a: {$a->name()}\n";
echo "   نام در b: {$b->name()}  ← دو نسخه‌ی ناسازگار از یک رکورد!\n";
echo "   کوئری‌های اجراشده: {$db->queryCount()} (هر خواندن = یک SELECT)\n\n";

// ۲) با نقشه‌ی هویت
echo "۲) با IdentityMap — همان دو خواندن:\n";
$map = new IdentityMap();
$mapper = new UserMapper($db, $map);
$db->resetLog();

$c = $mapper->findById(1);
$d = $mapper->findById(1);
$e = $mapper->findById(1); // سه بار خواندن
echo '   $c === $d و $d === $e؟ ' . var_export($c === $d && $d === $e, true) . "\n";
echo "   هر سه خواندن فقط یک کوئری زد؛ دو بقیه از نقشه آمدند.\n";
echo "   لاگ کوئری‌ها:\n";
foreach ($db->queryLog() as $sql) {
    echo "     {$sql}\n";
}

// ۳) سازگاری: تغییر روی یک نمونه، همه‌جا دیده می‌شود (چون خودش است)
echo "\n۳) سازگاری — تغییر روی c و خواندن از e:\n";
$c->rename('سارا محمدی (نام رسمی)');
echo "   نام از c: {$c->name()}\n";
echo "   نام از e: {$e->name()}  ← یکی است؛ چون هر دو همان یک شیءاند\n";
echo '   $c === $e؟ ' . var_export($c === $e, true) . "\n\n";

// ۴) کاربر دوم هم جدا نگه داشته می‌شود
$f = $mapper->findById(2);
echo "۴) کاربر ۲ هم در نقشه است اما نمونه‌ای جدا از کاربر ۱:\n";
echo '   $c === $f؟ ' . var_export($c === $f, true) . "\n";
echo "   اندازه‌ی نقشه: {$map->size()} (هر کاربر = یک شیء)\n\n";

echo "نتیجه: با IdentityMap هر رکورد دیتابیس در طول یک جلسه فقط یک representation دارد؛\n";
echo "کوئری کمتر، حافظه کمتر و مهم‌تر از همه: هیچ ناسازگاری بین نسخه‌های یک رکورد.\n";
