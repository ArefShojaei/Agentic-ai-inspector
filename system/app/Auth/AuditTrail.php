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

class AuditTrail
{
    public function __construct(
        private readonly \App\Database\Connection $connection,
    ) {
        $this->connection->execute(
            'CREATE TABLE IF NOT EXISTS audit_log (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                actor_id INTEGER,
                action VARCHAR(100),
                resource_type VARCHAR(100),
                resource_id VARCHAR(100),
                old_values TEXT NULL,
                new_values TEXT NULL,
                ip VARCHAR(45),
                created_at DATETIME DEFAULT (datetime(\'now\'))
            )'
        );
    }

    /**
     * ثبت یک عملیات حساس.
     *
     * @param int|null $actorId چه کسی (null = سیستم)
     * @param string $action نام عملیات — قرارداد dot: post.delete, role.update
     * @param string|null $oldValues وضعیت قبل (JSON)
     * @param string|null $newValues وضعیت بعد (JSON)
     */
    public function log(?int $actorId, string $action, string $resourceType, string $resourceId, ?string $oldValues = null, ?string $newValues = null, ?string $ip = null): void
    {
        $this->connection->execute(
            'INSERT INTO audit_log (actor_id, action, resource_type, resource_id, old_values, new_values, ip)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$actorId, $action, $resourceType, $resourceId, $oldValues, $newValues, $ip]
        );
    }

    /** کوئری رویدادهای یک منبع (برای صفحه‌ی «تاریخچه‌ی این پست») */
    public function forResource(string $resourceType, string $resourceId, int $limit = 50): array
    {
        return $this->connection->select(
            'SELECT actor_id, action, old_values, new_values, created_at FROM audit_log
             WHERE resource_type = ? AND resource_id = ?
             ORDER BY id DESC LIMIT ' . max(1, $limit),
            [$resourceType, $resourceId]
        );
    }
}
