<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: Registry به‌عنوان انبار سراسری اشیاء پرمصرف.
 * در bootstrap اشیاء Config/Logger/Db ثبت می‌شوند؛ کلاس‌ها (Db و App) خودشان برمی‌دارند؛
 * همان instance بودن با === و خطای کلید ناموجود/تکراری هم نشان داده می‌شود.
 * اجرا: /home/z/tools/php project/index.php
 */

spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/src/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

echo "=== الگوی Registry — انبار سراسری اشیاء پرمصرف ===\n\n";

// ---------- ۱) bootstrap: ثبت اشیاء پرمصرف (ترتیب مهم است) ----------
Registry::reset();
$logger = new Logger();
Registry::set('log', 'default', $logger);
Registry::set('config', 'app', new Config([
    'app_name' => 'فروشگاه‌بوک',
    'timezone' => 'Asia/Tehran',
]));

// Db در سازنده‌اش Logger را خودش از Registry برمی‌دارد — نمونه‌ی «کلاسی که برمی‌دارد»
Registry::set('db', 'primary', new Db('mysql:host=localhost;dbname=shop'));

echo "۱) bootstrap — اشیاء پرمصرف در Registry ثبت شدند:\n";
echo '   - log.default (Logger)، config.app (Config)، db.primary (Db)', "\n\n";

// ---------- ۲) اجرای App — وابستگی‌ها را خودش از Registry برمی‌دارد ----------
echo "۲) اجرای App (بدون تزریق وابستگی از سازنده):\n";
$app = new App();
echo "   اپ «{$app->run()}» دو کوئری زد و لاگ نوشت.\n\n";

// ---------- ۳) همان instance برمی‌گردد؟ (===) ----------
echo "۳) همان instance برمی‌گردد؟ (===)\n";
$dbA = Registry::get('db', 'primary');
$dbB = Registry::get('db', 'primary');
echo '   دو بار get(db.primary) → ', ($dbA === $dbB ? 'همان instance' : 'instance جدید!'), "\n";
echo '   شیء ثبت‌شده در bootstrap و get بعدی → ',
    (Registry::get('log', 'default') === $logger ? 'همان instance' : 'instance جدید!'), "\n\n";

// ---------- ۴) has برای بررسی قبل از برداشتن ----------
echo "۴) بررسی has قبل از get:\n";
echo '   has(db, primary): ', (Registry::has('db', 'primary') ? 'دارد' : 'ندارد'), "\n";
echo '   has(db, replica): ', (Registry::has('db', 'replica') ? 'دارد' : 'ندارد'), "\n\n";

// ---------- ۵) کلید ناموجود + مدیریت خطا ----------
echo "۵) کلید ناموجود و مدیریت خطا:\n";
try {
    Registry::get('db', 'replica'); // هنوز ثبت نشده
} catch (OutOfBoundsException $e) {
    echo '   خطا: ', $e->getMessage(), "\n";
    echo "   → fallback: ادامه‌ی کار با db.primary\n\n";
}

// ---------- ۶) کلید تکراری + مدیریت خطا ----------
echo "۶) کلید تکراری و مدیریت خطا:\n";
try {
    Registry::set('log', 'default', new Logger()); // دوباره‌ثبت = باگ bootstrap
} catch (LogicException $e) {
    echo '   خطا: ', $e->getMessage(), "\n";
    echo "   → عمداً خطا داد؛ بازنویسیِ بی‌صدا پنهان‌کننده‌ی باگ است\n\n";
}

// ---------- ۷) لاگ نهایی: همه از همان Logger واحد نوشتند ----------
echo "۷) لاگ نهایی Logger (یک instance، همه‌جا):\n";
foreach (Registry::get('log', 'default')->lines() as $line) {
    echo '   ', $line, "\n";
}

echo "\nنتیجه: bootstrap یک‌بار ثبت کرد؛ Db و App و index همه از همان نمونه‌ها برداشتند.\n";
echo "هشدار: این سادگی هزینه دارد — وابستگی‌ها از امضای کلاس پنهان شده‌اند (README را بخوانید).\n";
