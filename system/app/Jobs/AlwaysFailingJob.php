<?php

/**
 * کارهای صف (Queue Jobs)
 * ---------------------------
 * هر Job یک کلاس است که JobInterface را پیاده می‌کند.
 * چرا کلاس و نه closure؟ چون job باید serialize شود و در دیتابیس
 * بماند تا worker بعدی آن را بردارد.
 *
 * QueueWorker با Reflection وابستگی‌های constructor را از کانتینر
 * تزریق می‌کند و payload (داده‌های event) را هم پاس می‌دهد.
 */

declare(strict_types=1);

namespace App\Jobs;

use App\Core\Events\EventDispatcher;
use App\Core\Events\GenericEvent;
use App\Queue\JobInterface;
use App\Utils\Logger\Logger;

/**
 * کار همیشه-شکست‌خورده — برای دیدن عملکرد retry و failed_jobs در دمو.
 */
final class AlwaysFailingJob implements JobInterface
{
    public function handle(): void
    {
        throw new \RuntimeException('این job عمداً شکست می‌خورد (برای تست retry)');
    }

    public function queue(): string
    {
        return 'default';
    }
}
