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
 * Worker — مغز اجرای صف.
 * در production به‌صورت پروسه‌ی دائمی اجرا می‌شود:
 *   php console queue:work
 */
final class QueueWorker
{
    /** تأخیر تلاش مجدد به ازای هر attempt (ثانیه) */
    private const BACKOFF = [10, 30, 90, 300];

    public function __construct(
        private readonly DatabaseQueue $queue,
        private readonly \App\Core\Contracts\ContainerInterface $container,
        private readonly Logger $logger,
        private readonly int $maxAttempts = 3,
    ) {
    }

    /**
     * یک دور اجرا: بردار → اجرا کن → نتیجه را ثبت کن.
     * @return string وضعیت: executed / retrying / failed / empty
     */
    public function runNext(string $queue = 'default'): string
    {
        $job = $this->queue->pop($queue);
        if ($job === null) {
            return 'empty';
        }

        $this->logger->debug('Processing job', ['job' => $job->jobClass, 'id' => $job->id]);

        try {
            // ساخت instance با تزریق وابستگی + داده‌های payload
            $instance = $this->resolveJob($job);
            $instance->handle();

            $this->queue->deleteCompleted($job->id);
            $this->logger->info('Job succeeded', ['job' => $job->jobClass, 'id' => $job->id]);

            return 'executed';
        } catch (\Throwable $e) {
            $attempt = $job->attempts + 1;

            if ($attempt >= $this->maxAttempts) {
                $this->queue->markFailed($job, $e->getMessage());
                $this->logger->error('Job failed permanently', [
                    'job' => $job->jobClass,
                    'attempts' => $attempt,
                    'error' => $e->getMessage(),
                ]);
                return 'failed';
            }

            $delay = self::BACKOFF[min($attempt - 1, count(self::BACKOFF) - 1)];
            $this->queue->scheduleRetry($job->id, $attempt, $delay);

            $this->logger->warning('Job retry scheduled', [
                'job' => $job->jobClass,
                'attempt' => $attempt,
                'in' => $delay . 's',
                'error' => $e->getMessage(),
            ]);

            return 'retrying';
        }
    }

    /**
     * ساخت instance از job:
     * کلاس از container ساخته می‌شود (وابستگی‌ها تزریق می‌شوند)
     * و payload با reflection به constructor پاس می‌شود.
     */
    private function resolveJob(QueuedJob $job): JobInterface
    {
        $reflector = new \ReflectionClass($job->jobClass);
        $constructor = $reflector->getConstructor();

        $args = [];
        if ($constructor !== null) {
            foreach ($constructor->getParameters() as $parameter) {
                $name = $parameter->getName();
                $type = $parameter->getType();

                if (array_key_exists($name, $job->payload)) {
                    $args[] = $job->payload[$name];
                } elseif ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
                    $args[] = $this->container->get($type->getName());
                } elseif ($parameter->isDefaultValueAvailable()) {
                    $args[] = $parameter->getDefaultValue();
                } else {
                    throw new \RuntimeException("Cannot resolve job parameter \${$name}");
                }
            }
        }

        $instance = $reflector->newInstanceArgs($args);

        if (!$instance instanceof JobInterface) {
            throw new \RuntimeException('Job must implement JobInterface.');
        }

        return $instance;
    }
}
