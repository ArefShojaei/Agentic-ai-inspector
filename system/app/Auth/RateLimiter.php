<?php

/**
 * محدودسازی نرخ (Rate Limiter)
 * -------------------------------
 * جلوگیری از سوءاستفاده: لاگین‌های مکرر، ارسال پیام پی‌درپی، flood در API.
 *
 * الگوریتم Fixed Window با شمارنده:
 *   «در هر پنجره‌ی ۶۰ ثانیه‌ای، حداکثر N بار»
 *   - کلید = کاربر + IP + عملیات (مثلاً "login:5.6.7.8")
 *   - بعد از پر شدن شمارنده، درخواست‌ها 429 برمی‌گردند
 *
 * پیاده‌سازی با SQLite (persistent بین درخواست‌ها)؛
 * کلاس به CacheInterface هم می‌شود گره داد (برای Redis در production).
 *
 * نکته:
 *   Retry-After در پاسخ به کلاینت می‌گوید چند ثانیه صبر کند.
 */

declare(strict_types=1);

namespace App\Auth;

use App\Core\Exceptions\RateLimitException;

final class RateLimiter
{
    public function __construct(
        private readonly \App\Database\Connection $connection,
    ) {
        $this->connection->execute(
            'CREATE TABLE IF NOT EXISTS rate_limits (
                `key` VARCHAR(255) PRIMARY KEY,
                attempts INTEGER DEFAULT 0,
                reset_at INTEGER
            )'
        );
    }

    /**
     * افزایش شمارنده و بررسیِ آنی.
     * اگر ظرفیت تمام شده باشد، RateLimitException پرتاب می‌شود.
     *
     * @param string $key شناسه‌ی یکتای عملیات + کاربر (مثلاً login:ip)
     * @param int $maxAttempts حداکثر تلاش در پنجره
     * @param int $decaySeconds طول پنجره (ثانیه)
     */
    public function hit(string $key, int $maxAttempts = 5, int $decaySeconds = 60): void
    {
        $now = time();
        $row = $this->connection->selectOne(
            'SELECT attempts, reset_at FROM rate_limits WHERE `key` = ?',
            [$key]
        );

        // پنجره‌ی تازه؟ شمارنده را صفر کن
        if ($row === null || (int) $row['reset_at'] < $now) {
            $this->connection->execute(
                'INSERT OR REPLACE INTO rate_limits (`key`, attempts, reset_at) VALUES (?, 1, ?)',
                [$key, $now + $decaySeconds]
            );
            return;
        }

        $attempts = (int) $row['attempts'];
        if ($attempts >= $maxAttempts) {
            $secondsLeft = max(1, (int) $row['reset_at'] - $now);
            throw new RateLimitException("Too many attempts. Try again in {$secondsLeft}s.");
        }

        $this->connection->execute(
            'UPDATE rate_limits SET attempts = attempts + 1 WHERE `key` = ?',
            [$key]
        );
    }

    /**
     * بررسی بدون ثبت ضربه (برای نمایش به کاربر قبل از عملیات).
     */
    public function tooManyAttempts(string $key, int $maxAttempts = 5): bool
    {
        $row = $this->connection->selectOne(
            'SELECT attempts, reset_at FROM rate_limits WHERE `key` = ?',
            [$key]
        );

        if ($row === null || (int) $row['reset_at'] < time()) {
            return false;
        }

        return (int) $row['attempts'] >= $maxAttempts;
    }

    /**
     * پاک‌کردن شمارنده بعد از موفقیت (مثلاً بعد از لاگین درست).
     * کاربرِ درست را نباید بعد از موفقیت هم محدود کرد!
     */
    public function clear(string $key): void
    {
        $this->connection->execute('DELETE FROM rate_limits WHERE `key` = ?', [$key]);
    }

    /** چند ثانیه تا آزاد شدن قفل */
    public function availableIn(string $key): int
    {
        $row = $this->connection->selectOne(
            'SELECT reset_at FROM rate_limits WHERE `key` = ?',
            [$key]
        );
        if ($row === null) {
            return 0;
        }
        return max(0, (int) $row['reset_at'] - time());
    }
}
