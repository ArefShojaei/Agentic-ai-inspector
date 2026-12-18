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
 * زمان‌بند (Scheduler)
 *
 * به‌جای ده‌ها خط crontab، همه‌چیز را در کد تعریف می‌کنیم:
 *
 *   $scheduler->daily('02:00')->call(fn() => ...);
 *   $scheduler->everyMinutes(5)->call(...);
 *
 * و فقط یک cron می‌گذاریم که هر دقیقه schedule:run را صدا بزند.
 */
final class Scheduler
{
    /** @var array<int, array{expression: string, callback: callable, description: string}> */
    private array $tasks = [];

    public function __construct(
        private readonly Logger $logger,
    ) {
    }

    /** افزودن تسک با کرون‌اکسپرشن ۵ فیلدی (m h dom mon dow) */
    public function cron(string $expression, callable $callback, string $description = ''): self
    {
        $this->tasks[] = compact('expression', 'callback', 'description');
        return $this;
    }

    /** میان‌برهای رایج */
    public function everyMinute(callable $callback, string $description = ''): self
    {
        return $this->cron('* * * * *', $callback, $description);
    }

    public function everyMinutes(int $minutes, callable $callback, string $description = ''): self
    {
        return $this->cron("*/{$minutes} * * * *", $callback, $description);
    }

    public function hourly(callable $callback, string $description = ''): self
    {
        return $this->cron('0 * * * *', $callback, $description);
    }

    public function daily(string $time, callable $callback, string $description = ''): self
    {
        [$hour, $minute] = array_pad(explode(':', $time), 2, '0');
        return $this->cron("{$minute} {$hour} * * *", $callback, $description);
    }

    /**
     * اجرای تسک‌های رسیده‌ی زمانشان.
     * این متد باید هر دقیقه صدا زده شود (schedule:run).
     */
    public function runDue(?DateTime $now = null): array
    {
        $now ??= new DateTime();
        $ran = [];

        foreach ($this->tasks as $task) {
            if ($this->isDue($task['expression'], $now)) {
                ($task['callback'])($now);
                $ran[] = $task['description'] !== '' ? $task['description'] : $task['expression'];
                $this->logger->info('Scheduled task executed', ['task' => $task['description'] ?: $task['expression']]);
            }
        }

        return $ran;
    }

    /** لیست تسک‌های ثبت‌شده (برای دستور schedule:list) */
    public function tasks(): array
    {
        return array_map(
            static fn(array $t): array => ['expression' => $t['expression'], 'description' => $t['description']],
            $this->tasks
        );
    }

    /**
     * ارزیابی ساده‌ی cron expression
     * پشتیبانی: * ، عدد ، استپ (هر n دقیقه)
     */
    private function isDue(string $expression, DateTime $now): bool
    {
        $fields = explode(' ', preg_replace('/\s+/', ' ', trim($expression)));
        if (count($fields) !== 5) {
            return false;
        }

        $values = [
            (int) $now->format('i'), // minute
            (int) $now->format('H'), // hour
            (int) $now->format('j'), // day of month
            (int) $now->format('n'), // month
            (int) $now->format('w'), // day of week
        ];

        foreach ($fields as $i => $field) {
            if ($field === '*') {
                continue;
            }
            if (str_starts_with($field, '*/')) {
                $step = (int) substr($field, 2);
                if ($step === 0 || $values[$i] % $step !== 0) {
                    return false;
                }
                continue;
            }
            if ((int) $field !== $values[$i]) {
                return false;
            }
        }

        return true;
    }
}
