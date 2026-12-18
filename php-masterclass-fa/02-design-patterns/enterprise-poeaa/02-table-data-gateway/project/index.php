<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: مدیریت کاربران با UserGateway.
 * تمام SQL (یا معادل درون‌حافظه‌ی آن) فقط و فقط داخل Gateway است.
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
$gateway = new UserGateway($db);

echo "=== الگوی Table Data Gateway — درگاه جدول کاربران ===\n\n";

// ۱) درج کاربران
echo "۱) ثبت سه کاربر با gateway->insert():\n";
$gateway->insert('سارا محمدی', 'sara@example.com');
$gateway->insert('رضا کریمی', 'reza@example.com');
$gateway->insert('مینا تهرانی', 'mina@example.com', isActive: false);
echo "   انجام شد (تعداد رکوردها: " . count($gateway->findAll()) . ")\n\n";

// ۲) خواندن با شناسه — رکورد خام برمی‌گردد، نه شیء
echo "۲) gateway->findById(2) — خروجی آرایه‌ی خام:\n";
$row = $gateway->findById(2);
echo "   {$row['name']} <{$row['email']}>\n\n";

// ۳) جست‌وجو با ایمیل
echo "۳) gateway->findByEmail('sara@example.com'):\n";
$row = $gateway->findByEmail('sara@example.com');
echo "   یافت شد: {$row['name']} (شناسه {$row['id']})\n\n";

// ۴) فقط کاربران فعال
echo "۴) gateway->findActive() — فقط کاربران فعال:\n";
foreach ($gateway->findActive() as $r) {
    echo "   - {$r['name']}\n";
}
echo "\n";

// ۵) به‌روزرسانی و حذف از طریق همان شیء واحد
echo "۵) غیرفعال‌سازی کاربر ۱ و حذف کاربر ۳:\n";
$gateway->update(1, ['is_active' => false]);
$gateway->delete(3);
echo "   کاربران فعال باقی‌مانده: " . count($gateway->findActive()) . "\n\n";

// ۶) دامنه جدا از دسترسی داده
echo "۶) ساختن شیء دامنه از روی رکورد خام (لایه‌ی فراخوان این کار را می‌کند):\n";
$row = $gateway->findById(2);
$user = new User((int) $row['id'], $row['name'], $row['email'], (bool) $row['is_active']);
echo '   ' . $user->label() . "\n";
echo "   متد label() متعلق به دامنه است — Gateway از وجود آن بی‌خبر است.\n\n";

echo "کل کوئری‌های اجراشده: {$db->queryCount()} (همه از داخل UserGateway)\n";
