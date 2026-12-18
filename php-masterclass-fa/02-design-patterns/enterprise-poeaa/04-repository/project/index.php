<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: UserRepository با دو پیاده‌سازی (InMemory و SQL).
 * سرویس/دامنه فقط با Interface کار می‌کند؛ تست‌ها با پیاده‌سازی حافظه‌ای.
 * اجرا: /home/z/tools/php project/index.php
 */

spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/src/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

/** شبیه‌ساز «تست واحد» — با Repository درون‌حافظه، بدون هیچ دیتابیسی */
function runTests(UserRepositoryInterface $repo): void
{
    $asserts = 0;

    $sara = new User('سارا محمدی', 'sara@example.com');
    $reza = new User('رضا کریمی', 'reza@example.com', isAdmin: true);
    $repo->save($sara);
    $repo->save($reza);

    // تست ۱: بازیابی با ایمیل
    $found = $repo->findByEmail('sara@example.com');
    assert($found !== null && $found->name() === 'سارا محمدی');
    $asserts++;

    // تست ۲: شناسه‌ی خودکار بعد از save
    assert($sara->id() !== null);
    $asserts++;

    // تست ۳: بازگرداندن همه
    assert(count($repo->findAll()) === 2);
    $asserts++;

    // تست ۴: حذف
    $repo->delete($sara->id());
    assert($repo->findById($sara->id()) === null);
    $asserts++;

    echo "   ۴ assertions پاس شد (بدون حتی یک دیتابیس!)\n";
}

// لایه‌ی سرویس — فقط با Interface حرف می‌زند، پیاده‌سازی برایش مهم نیست
final class AdminPanel
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {
    }

    public function listAdmins(): array
    {
        return array_values(array_filter(
            $this->users->findAll(),
            static fn (User $u): bool => $u->isAdmin()
        ));
    }
}

echo "=== الگوی Repository — یک Interface، دو پیاده‌سازی ===\n\n";

echo "۱) «تست واحد» با InMemoryUserRepository (سرعت: فقط آرایه):\n";
runTests(new InMemoryUserRepository());

echo "\n۲) همان سناریو با SqlUserRepository (تعویض پیاده‌سازی، بدون تغییر کد):\n";
$db = new InMemoryDatabase();
$db->createTable('users');
$sqlRepo = new SqlUserRepository($db);
$sqlRepo->save(new User('مینا تهرانی', 'mina@example.com'));
$sqlRepo->save(new User('علی نوری', 'ali@example.com', isAdmin: true));
$sqlRepo->save(new User('حسین رستمی', 'hossein@example.com', isAdmin: true));
$panel = new AdminPanel($sqlRepo);
echo "   مدیرها از دید AdminPanel (که فقط Interface را می‌شناسد):\n";
foreach ($panel->listAdmins() as $admin) {
    echo "   - {$admin->name()} <{$admin->email()}>\n";
}

echo "\n۳) کوئری‌های SQL واقعی که پیاده‌سازی SQL اجرا کرد:\n";
foreach ($db->queryLog() as $i => $sql) {
    echo '   ' . ($i + 1) . ". {$sql}\n";
}

echo "\nنتیجه: سرویس و تست‌ها به Interface وابسته‌اند؛\n";
echo "InMemory برای تست سریع، SQL برای تولید — سوییچ بین آن‌ها فقط یک خط است.\n";
