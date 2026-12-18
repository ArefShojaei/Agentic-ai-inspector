<?php

declare(strict_types=1);

// ─────────────────────────────────────────────────────────────
// کد «بعد»: همان خروجی، APIِ سالم
// درمان‌ها:
//   Rename Method                     → get_usr_perms ← getUserPermissions
//   Replace Error Code with Exception → findUserId استثنا می‌دهد
//   Replace Magic Number              → MAX_FAILED_LOGINS
//   Introduce Null Object             → NullActivityLogger به‌جای null چک‌ها
//   Encapsulate Collection            → RoleCollection فقط-خواندنی
//   Add Parameter (با مقدار پیش‌فرض)  → greet با احوال‌پرسی قابل‌تنظیم
// ─────────────────────────────────────────────────────────────

// ─── Introduce Null Object ───
interface ActivityLogger
{
    /** ثبت پیام و برگرداندن نتیجه‌ی آن */
    public function log(string $message): string;
}

final class NullActivityLogger implements ActivityLogger
{
    public function log(string $message): string
    {
        return 'فعالیت ثبت نشد (لاگری تنظیم نیست).';
    }
}

final class EchoActivityLogger implements ActivityLogger
{
    public function log(string $message): string
    {
        return 'فعالیت ثبت شد.';
    }
}

// ─── Encapsulate Collection ───
final class RoleCollection
{
    /** @param list<string> $roles */
    private function __construct(private readonly array $roles)
    {
    }

    public static function of(string ...$roles): self
    {
        return new self(array_values($roles));
    }

    /** برگرداندن نسخه‌ی تازه — این مجموعه هرگز از بیرون دستکاری نمی‌شود */
    public function withAdded(string $role): self
    {
        $copy = $this->roles;
        $copy[] = $role;

        return new self($copy);
    }

    public function toString(): string
    {
        return implode('، ', $this->roles);
    }
}

// ─── Replace Error Code with Exception ───
final class UserNotFoundException extends RuntimeException
{
}

final class UserManager
{
    public const MAX_FAILED_LOGINS = 3; // Replace Magic Number with Symbolic Constant

    private int $failedLogins = 0;

    public function __construct(private readonly ActivityLogger $logger = new NullActivityLogger())
    {
    }

    public function getUserPermissions(string $username): array
    {
        return $this->permissions[$username] ?? [];
    }

    /** @var array<string, list<string>> */
    private array $permissions = [
        'maryam' => ['order:read', 'order:write'],
        'hosein' => ['order:read'],
    ];

    /** @var array<string, int> */
    private array $ids = ['maryam' => 42, 'hosein' => 17];

    private RoleCollection $roles;

    public function findUserId(string $username): int
    {
        return $this->ids[$username] ?? throw new UserNotFoundException('کاربر پیدا نشد.');
    }

    public function recordFailedLogin(): int
    {
        $this->failedLogins++;

        return $this->failedLogins;
    }

    /** null چک حذف شد: لاگرِ «هیچ» همیشه هست */
    public function logActivity(string $user, string $action): string
    {
        return $this->logger->log("کاربر {$user}: {$action}");
    }

    public function roles(): RoleCollection
    {
        return $this->roles ??= RoleCollection::of('admin', 'editor');
    }
}

// ─── Add Parameter با مقدار پیش‌فرض → رفتار قبلی حفظ می‌شود ───
function greet(string $username, string $greeting = 'سلام'): string
{
    return "{$greeting}، {$username}!";
}

// ─── اجرای برنامه: همان سناریو ───
$mgr = new UserManager();

echo 'دسترسی‌های maryam: ' . implode('، ', $mgr->getUserPermissions('maryam')) . "\n";
echo 'شناسه‌ی کاربر maryam: ' . $mgr->findUserId('maryam') . "\n";

try {
    $mgr->findUserId('nobody');
} catch (UserNotFoundException $e) {
    echo 'جستجوی کاربر nobody: ' . $e->getMessage() . "\n";
}

while (true) {
    $fails = $mgr->recordFailedLogin();
    echo "شکست ورود شماره‌ی {$fails}\n";
    if ($fails >= UserManager::MAX_FAILED_LOGINS) {
        echo "نتیجه: حساب کاربری قفل شد.\n";
        break;
    }
}

echo $mgr->logActivity('maryam', 'ورود ناموفق') . "\n";

// افزودن نقش، این‌بار از درِ اصلی (و روی نسخه‌ی تازه، نه آرایه‌ی خام)
$roles = $mgr->roles()->withAdded('author');
echo 'نقش‌ها: ' . $roles->toString() . "\n";

echo 'خوشامد: ' . greet('maryam') . "\n";
