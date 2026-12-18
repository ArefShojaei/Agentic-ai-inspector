<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: حواله‌ی بانکی با Unit of Work.
 * تغییرات حساب‌ها در حافظه جمع می‌شود و همه در یک تراکنش اعمال می‌شود.
 * اجرا: /home/z/tools/php project/index.php
 */

spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/src/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

$db = new InMemoryDatabase();
$db->createTable('accounts');
$mapper = new AccountMapper($db);
$unitOfWork = new UnitOfWork($db, $mapper);

/** حواله: دو تغییر، یک تراکنش — یا هر دو، یا هیچ‌کدام */
function transfer(UnitOfWork $uow, AccountMapper $mapper, int $from, int $to, float $amount): void
{
    $src = $mapper->findById($from)
        ?? throw new RuntimeException("حساب {$from} پیدا نشد.");
    $dst = $mapper->findById($to)
        ?? throw new RuntimeException("حساب {$to} پیدا نشد.");

    // تغییرات فقط در حافظه — هنوز هیچ UPDATE ای اجرا نشده
    $src->withdraw($amount); // اگر موجودی کم باشد، همین‌جا استثنا می‌دهد
    $dst->deposit($amount);

    // هر دو تغییر را ثبت می‌کنیم تا در commit با هم اعمال شوند
    $uow->registerDirty($src);
    $uow->registerDirty($dst);

    $uow->commit(); // هر دو UPDATE در یک تراکنش
}

// ---------- مقداردهی اولیه ----------
$mapper->insert(Account::open('سارا محمدی', 1_000_000.0));
$mapper->insert(Account::open('رضا کریمی', 300_000.0));
$db->resetLog();

echo "=== الگوی Unit of Work — حواله‌ی بانکی ===\n\n";

$balance = static fn (int $id): float => (float) $mapper->findById($id)?->balance();

// ۱) حواله‌ی موفق
echo "۱) وضعیت اولیه — سارا: " . number_format($balance(1)) . " | رضا: " . number_format($balance(2)) . " تومان\n";
echo "   حواله‌ی ۲۵۰,۰۰۰ تومانی از سارا به رضا:\n";
transfer($unitOfWork, $mapper, 1, 2, 250_000.0);
echo "   بعد از commit — سارا: " . number_format($balance(1)) . " | رضا: " . number_format($balance(2)) . " تومان\n\n";

// ۲) تغییرات قبل از commit در حافظه‌اند، نه دیتابیس
echo "۲) شروع حواله‌ی دوم (۵۰۰,۰۰۰ از رضا به سارا) — قبل از commit:\n";
$reza = $mapper->findById(2) ?? throw new RuntimeException('حساب پیدا نشد.');
$sara = $mapper->findById(1) ?? throw new RuntimeException('حساب پیدا نشد.');
$reza->withdraw(500_000.0); // موجودی رضا ۵۵۰,۰۰۰ است — تازه کافی است
$sara->deposit(500_000.0);
$unitOfWork->registerDirty($reza);
$unitOfWork->registerDirty($sara);
echo "   تغییرات ثبت‌شده در انتظار commit: {$unitOfWork->pendingCount()} شیء\n";
echo "   موجودی «رضا در دیتابیس» هنوز: " . number_format($balance(2)) . " تومان\n";

// ۳) rollback: تغییرات دور ریخته می‌شوند — دیتابیس دست‌نخورده
$discarded = $unitOfWork->rollback();
echo "   rollback شد؛ {$discarded} تغییر دور ریخته شد (صفر کوئری!)\n";
echo "   موجودی رضا در دیتابیس: " . number_format($balance(2)) . " تومان\n\n";

// ۴) حواله‌ی ناموفق: قانون دامنه وسط کار استثنا می‌دهد → تراکنش ROLLBACK
echo "۳) حواله‌ی ناموفق — برداشت ۹۹۹,۰۰۰ از رضا (موجودی کافی نیست):\n";
try {
    transfer($unitOfWork, $mapper, 2, 1, 999_000.0);
} catch (DomainException $e) {
    echo "   استثنا: {$e->getMessage()}\n";
}
echo "   بعد از شکست — سارا: " . number_format($balance(1)) . " | رضا: " . number_format($balance(2)) . " تومان (دست‌نخورده)\n\n";

// ۵) حساب جدید + ثبت در همان تراکنش
echo "۴) افتتاح حساب جدید و واریز اولیه (registerNew + commit):\n";
$newAccount = Account::open('مینا تهرانی', 50_000.0);
$unitOfWork->registerNew($newAccount);
$ops = $unitOfWork->commit();
echo "   حساب {$newAccount->owner()} با شناسه {$newAccount->id()} با {$ops} عملیات ثبت شد\n";
echo "   موجودی مینا در دیتابیس: " . number_format($balance(3)) . " تومان\n\n";

// ۶) لاگ کامل کوئری‌ها
echo "۵) لاگ کوئری‌ها و تراکنش‌ها از ابتدای سناریو:\n";
foreach ($db->queryLog() as $i => $sql) {
    echo '   ' . str_pad((string) ($i + 1), 2, ' ', STR_PAD_LEFT) . ". {$sql}\n";
}
echo "\nدقت کنید: هر حواله دو UPDATE دارد ولی داخل یک BEGIN/COMMIT؛\n";
echo "و rollback حافظه‌ای حتی یک کوئری هم اجرا نکرد.\n";
