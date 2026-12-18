<?php

declare(strict_types=1);

// ─────────────────────────────────────────────────────────────
// کد «قبل»: UserManager — یک سبد پر از بوی API
// بوها:
//   Rename Method          → get_usr_perms (تلفظ و املا و معلوم نیست)
//   Error Code             → findUserId یافت‌نشدن را با -1 می‌گوید
//   Magic Number           → ۳ یعنی حداکثر شکست ورود
//   null چک‌های زنجیره‌ای   → لاگرِ اختیاری، همه‌جا null چک
//   آرایه‌ی خام از getter   → هر مصرف‌کننده‌ای می‌تواند نقش‌ها را دستکاری کند
// ─────────────────────────────────────────────────────────────

final class UserManager
{
    private array $ids = ['maryam' => 42, 'hosein' => 17];
    private array $permissions = [
        'maryam' => ['order:read', 'order:write'],
        'hosein' => ['order:read'],
    ];
    private array $roles = ['admin', 'editor'];
    private int $failedLogins = 0;
    private $logger = null; // callable|null — پنهان‌ترین منبع if های کد

    /** بوی: اسم متد — حتی تلفظش معلوم نیست */
    public function get_usr_perms(string $username): array
    {
        return $this->permissions[$username] ?? [];
    }

    /** بوی: کد خطا به‌جای استثنا — فراخواننده یادش می‌رود چک کند */
    public function findUserId(string $username): int
    {
        if (isset($this->ids[$username])) {
            return $this->ids[$username];
        }

        return -1;
    }

    public function recordFailedLogin(): int
    {
        $this->failedLogins++;

        return $this->failedLogins;
    }

    /** بوی: null چک — با هر لاگرِ تازه، این if به کل کدبِیس سرایت می‌کند */
    public function logActivity(string $user, string $action): string
    {
        if ($this->logger !== null) {
            ($this->logger)("کاربر {$user}: {$action}");

            return 'فعالیت ثبت شد.';
        }

        return 'فعالیت ثبت نشد (لاگری تنظیم نیست).';
    }

    /** بوی: برگرداندن آرایه‌ی خام — کپسوله‌سازی صفر */
    public function getRoles(): array
    {
        return $this->roles;
    }
}

function greet(string $username): string
{
    return "سلام، {$username}!";
}

// ─── اجرای برنامه ───
$mgr = new UserManager();

echo 'دسترسی‌های maryam: ' . implode('، ', $mgr->get_usr_perms('maryam')) . "\n";
echo 'شناسه‌ی کاربر maryam: ' . $mgr->findUserId('maryam') . "\n";

if ($mgr->findUserId('nobody') === -1) {
    echo "جستجوی کاربر nobody: کاربر پیدا نشد.\n";
}

// بوی: عدد جادویی در کد مصرف‌کننده — ۳ از کجا آمد؟
while (true) {
    $fails = $mgr->recordFailedLogin();
    echo "شکست ورود شماره‌ی {$fails}\n";
    if ($fails >= 3) {
        echo "نتیجه: حساب کاربری قفل شد.\n";
        break;
    }
}

echo $mgr->logActivity('maryam', 'ورود ناموفق') . "\n";

// آرایه‌ی خام: بیرون از کلاس، بدون هیچ کنترلی، نقش تازه اضافه شد
$roles = $mgr->getRoles();
$roles[] = 'author';
echo 'نقش‌ها: ' . implode('، ', $roles) . "\n";

echo 'خوشامد: ' . greet('maryam') . "\n";
