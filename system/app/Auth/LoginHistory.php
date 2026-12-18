<?php

/**
 * تاریخچه ورود و ردیتابی عملیات حساس (Login History + Audit Trail)
 * --------------------------------------------------------------------
 * LoginHistory:
 *   هر ورود با IP / User-Agent ثبت می‌شود؛
 *   کاربر در «دستگاه‌های ناشناس» را می‌بیند و می‌تواند آن‌ها را خروج اجباری کند.
 *
 * AuditTrail:
 *   «چه کسی، چه زمانی، چه کاری روی چه چیزی کرد» — برای عملیات حساس:
 *   تغییر رمز، حذف پست، تغییر نقش، تراکنش مالی.
 *   تفاوت با لاگ عادی: لاگ برای برنامه‌نویس است، Audit برای accountant حقوقی.
 *
 * جدول‌های هر دو ساده‌اند؛ در سیستم واقعی با Queue نوشته می‌شوند
 * تا کاربر را معطل نکنند (ما در ماژول Queue همین کار را می‌کنیم).
 */

declare(strict_types=1);

namespace App\Auth;

class LoginHistory
{
    public function __construct(
        private readonly \App\Database\Connection $connection,
    ) {
        $this->connection->execute(
            'CREATE TABLE IF NOT EXISTS login_history (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                ip VARCHAR(45),
                user_agent VARCHAR(255),
                logged_at DATETIME DEFAULT (datetime(\'now\'))
            )'
        );
    }

    /** ثبت یک ورود موفق */
    public function record(int $userId, string $ip, string $userAgent): void
    {
        $this->connection->execute(
            'INSERT INTO login_history (user_id, ip, user_agent) VALUES (?, ?, ?)',
            [$userId, $ip, substr($userAgent, 0, 255)]
        );
    }

    /** آخرین ورودهای کاربر — برای بخش «فعالیت حساب» پروفایل */
    public function forUser(int $userId, int $limit = 10): array
    {
        return $this->connection->select(
            'SELECT ip, user_agent, logged_at FROM login_history
             WHERE user_id = ? ORDER BY id DESC LIMIT ' . max(1, $limit),
            [$userId]
        );
    }

    /** شمارش ورودهای موفق (برای داشبورد امنیتی) */
    public function countForUser(int $userId): int
    {
        return (int) ($this->connection->selectOne(
            'SELECT COUNT(*) AS c FROM login_history WHERE user_id = ?',
            [$userId]
        )['c'] ?? 0);
    }
}
