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
 * همگام‌سازی پست با موتور جستجو (مثل Elasticsearch/Meilisearch).
 * جدا از newsletter چون: اولویت متفاوت، شکست مستقل، قابل retry جدا.
 */
final class SyncSearchIndexJob implements JobInterface
{
    public function __construct(
        private readonly Logger $logger,
        private readonly int $postId = 0,
    ) {
    }

    public function handle(): void
    {
        if ($this->postId <= 0) {
            throw new \RuntimeException("SyncSearchIndexJob: invalid postId");
        }

        // در پروژه‌ی واقعی: HTTP POST به search service
        $this->logger->info("[SEARCH-INDEX] Post #{$this->postId} indexed successfully");
    }

    public function queue(): string
    {
        return 'default';
    }
}
