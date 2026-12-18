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
 * ارسال خبرنامه برای پست تازه منتشرشده.
 * در production: EmailChannel واقعی به جای log.
 */
final class SendNewsletterJob implements JobInterface
{
    public function __construct(
        private readonly Logger $logger,
        private readonly int $postId = 0,
    ) {
    }

    public function handle(): void
    {
        // پست ناموجود → Job با Exception شکست می‌خورد و retry می‌شود
        if ($this->postId <= 0) {
            throw new \RuntimeException("NewsletterJob: invalid postId [{$this->postId}]");
        }

        $post = \App\Core\Application::getInstance()->get('db')
            ->selectOne('SELECT title FROM posts WHERE id = ?', [$this->postId]);

        if ($post === null) {
            throw new \RuntimeException("NewsletterJob: post [{$this->postId}] not found");
        }

        $this->logger->info("[NEWSLETTER] Sending for post #{$this->postId}: {$post['title']}");
    }

    public function queue(): string
    {
        return 'emails';
    }
}
