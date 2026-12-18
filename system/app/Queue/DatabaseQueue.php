<?php

/**
 * صف کارها (Queue System) + زمان‌بند (Scheduler)
 * ----------------------------------------------------
 * چرا صف؟
 *   کاربر ثبت‌نام می‌کند → باید ۳ ایمیل ارسال شود (خوش‌آمد + تأیید + خبرنامه)
 *   اگر همان‌جا ارسال کنیم، کاربر ۵ ثانیه منتظر می‌ماند!
 *   راه‌حل: کار «سنگین/کند/غیرحیاتی» را در صف بگذار و فوری جواب بده.
 *
 * جریان:
 *   dispatch(SendWelcomeEmailJob) → جدول jobs (status=pending)
 *   Worker (پروسه/cron جدا) → برداشتن → اجرا → موفق: done / ناموفق: retry
 *
 * Retry با Backoff:
 *   شکست ۱ → ۱۰ ثانیه بعد، شکست ۲ → ۳۰ ثانیه، شکست ۳ → ۹۰ ثانیه
 *   بعد از maxAttempts → جدول failed_jobs برای بررسی دستی
 *
 * Scheduler:
 *   «هر شب ۳ بامداد گزارش بگیر» — بدون cron line های متعدد،
 *   فقط یک cron خالص: * * * * * php console schedule:run
 */

declare(strict_types=1);

namespace App\Queue;

use App\Database\Connection;
use App\Utils\Logger\Logger;
use DateTime;

/**
 * صف مبتنی بر دیتابیس — ساده، قابل‌اعتماد، بدون Redis.
 * برای مقیاس بزرگ، همین interface با Redis پیاده می‌شود.
 */
final class DatabaseQueue
{
    public function __construct(
        private readonly Connection $connection,
    ) {
        $this->connection->execute(
            'CREATE TABLE IF NOT EXISTS jobs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                queue VARCHAR(100) DEFAULT "default",
                job_class VARCHAR(255),
                payload TEXT,
                attempts INTEGER DEFAULT 0,
                reserved_at INTEGER NULL,
                available_at INTEGER,
                created_at DATETIME DEFAULT (datetime(\'now\'))
            )'
        );

        $this->connection->execute(
            'CREATE TABLE IF NOT EXISTS failed_jobs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                queue VARCHAR(100),
                job_class VARCHAR(255),
                payload TEXT,
                error TEXT,
                failed_at DATETIME DEFAULT (datetime(\'now\'))
            )'
        );
    }

    /**
     * افزودن کار به صف.
     * payload داده‌های constructor هستند — serialize می‌شوند.
     */
    public function push(string $jobClass, array $payload = [], string $queue = 'default', int $delaySeconds = 0): int
    {
        $this->connection->execute(
            'INSERT INTO jobs (queue, job_class, payload, available_at) VALUES (?, ?, ?, ?)',
            [$queue, $jobClass, (string) json_encode($payload, JSON_UNESCAPED_UNICODE), time() + $delaySeconds]
        );

        return $this->connection->lastInsertId();
    }

    /**
     * برداشتن کار آماده‌ی بعدی.
     * «reserved_at» جلوی برداشتن همزمان توسط دو worker را می‌گیرد
     * (lock خشن ولی کارا برای این سطح).
     */
    public function pop(string $queue = 'default', int $reserveSeconds = 60): ?QueuedJob
    {
        $now = time();

        $job = $this->connection->selectOne(
            'SELECT * FROM jobs
             WHERE queue = ? AND available_at <= ? AND (reserved_at IS NULL OR reserved_at < ?)
             ORDER BY id ASC LIMIT 1',
            [$queue, $now, $now - $reserveSeconds]
        );

        if ($job === null) {
            return null;
        }

        $this->connection->execute(
            'UPDATE jobs SET reserved_at = ? WHERE id = ?',
            [$now, $job['id']]
        );

        return new QueuedJob(
            (int) $job['id'],
            (string) $job['job_class'],
            (array) json_decode((string) $job['payload'], true) ?: [],
            (int) $job['attempts'],
        );
    }

    /** حذف کار موفق */
    public function deleteCompleted(int $jobId): void
    {
        $this->connection->execute('DELETE FROM jobs WHERE id = ?', [$jobId]);
    }

    /** برنامه‌ریزی تلاش مجدد با backoff نمایی */
    public function scheduleRetry(int $jobId, int $attempt, int $delaySeconds): void
    {
        $this->connection->execute(
            'UPDATE jobs SET attempts = ?, reserved_at = NULL, available_at = ? WHERE id = ?',
            [$attempt, time() + $delaySeconds, $jobId]
        );
    }

    /** انتقال به failed_jobs (قبر کارها برای بررسی دستی) */
    public function markFailed(QueuedJob $job, string $error): void
    {
        $this->connection->execute('DELETE FROM jobs WHERE id = ?', [$job->id]);
        $this->connection->execute(
            'INSERT INTO failed_jobs (queue, job_class, payload, error) VALUES (?, ?, ?, ?)',
            [$job->jobClass === '' ? 'default' : 'default', $job->jobClass, (string) json_encode($job->payload), $error]
        );
    }

    /** کارهای شکست‌خورده (برای پنل مدیر) */
    public function failedJobs(int $limit = 20): array
    {
        return $this->connection->select('SELECT * FROM failed_jobs ORDER BY id DESC LIMIT ' . max(1, $limit));
    }
}
