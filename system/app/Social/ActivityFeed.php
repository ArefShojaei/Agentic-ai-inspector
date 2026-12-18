<?php

/**
 * ماژول اجتماعی (Social Systems)
 * -----------------------------------
 * رفتارهای اجتماعی پرکاربرد:
 *
 *   LikeService      → لایک/آنلایک (پست و نظر) — مثل Instagram
 *   BookmarkService  → ذخیره‌ی «بعداً می‌خوانم»
 *   RatingService    → امتیاز ۱ تا ۵ (مثلاً امتیاز مقاله یا محصول)
 *   ActivityFeed     → فید مرکزی «کاربر X پست Y را لایک کرد»
 *   Timeline         → پست‌های کسانی که دنبال می‌کنم (شبیه فید اینستاگرام)
 *
 * نکته‌ی معماری:
 *   ActivityFeed با رویدادها پر می‌شود — هر سیستمی که می‌خواهد
 *   در فید دیده شود، فقط رویدادش را منتشر می‌کند (decoupling).
 *   این همان چیزی است که Timeline اینستاگرام را «اجتماعی» می‌کند.
 */

declare(strict_types=1);

namespace App\Social;

use App\Core\Events\EventDispatcher;
use App\Core\Events\GenericEvent;
use App\Database\Connection;
use App\Core\Exceptions\ValidationException;

/**
 * فید فعالیت (Activity Feed)
 *
 * هر رویداد اجتماعی یک ردیف در activities ذخیره می‌شود:
 *   (actor_id, verb, object_type, object_id, meta)
 * مثال: (۱۵, 'liked', 'post', ۸۲, {...})
 *
 * فید شخصی = رخدادهای خودم + کسانی که دنبال می‌کنم.
 * این الگو (Fan-out on read) ساده‌ترین راه پیاده‌سازی فید است؛
 * نسخه‌ی پیشرفته (fan-out on write) برای مقیاس اینستاگرامی لازم می‌شود.
 */
final class ActivityFeed
{
    public function __construct(
        private readonly Connection $connection,
        private readonly EventDispatcher $events,
    ) {
        // روی رویدادهای اجتماعی گوش می‌دهیم
        $this->events->listen('post.liked', function ($event): void {
            $p = $event->payload();
            $this->record((int) $p['user_id'], 'liked', 'post', (int) $p['post_id']);
        });

        $this->events->listen('post.published', function ($event): void {
            $p = $event->payload();
            $this->record((int) $p['author_id'], 'published', 'post', (int) $p['post_id']);
        });

        $this->events->listen('comment.approved', function ($event): void {
            $p = $event->payload();
            $this->record((int) $p['user_id'], 'commented', 'post', (int) $p['post_id']);
        });
    }

    /** ثبت فعالیت — برای رویدادهای فوق خودکار صدا زده می‌شود */
    public function record(int $actorId, string $verb, string $objectType, int $objectId, array $meta = []): int
    {
        $this->connection->execute(
            'INSERT INTO activities (actor_id, verb, object_type, object_id, meta, created_at)
             VALUES (?, ?, ?, ?, ?, datetime(\'now\'))',
            [$actorId, $verb, $objectType, $objectId, (string) json_encode($meta, JSON_UNESCAPED_UNICODE)]
        );

        return $this->connection->lastInsertId();
    }

    /**
     * فید شخصی: رخدادهای خودم + افرادی که follow می‌کنم.
     * صفحه‌ی «Home» شبکه‌های اجتماعی.
     */
    public function personalFeed(int $userId, int $limit = 30): array
    {
        return $this->connection->select(
            'SELECT a.*, u.name AS actor_name FROM activities a
             JOIN users u ON u.id = a.actor_id
             WHERE a.actor_id = ?
                OR a.actor_id IN (SELECT following_id FROM follows WHERE follower_id = ?)
             ORDER BY a.id DESC LIMIT ' . max(1, $limit),
            [$userId, $userId]
        );
    }

    /** فید عمومی (Discover) — آخرین فعالیت‌های کل سایت */
    public function globalFeed(int $limit = 30): array
    {
        return $this->connection->select(
            'SELECT a.*, u.name AS actor_name FROM activities a
             JOIN users u ON u.id = a.actor_id
             ORDER BY a.id DESC LIMIT ' . max(1, $limit)
        );
    }

    /** تبدیل رکورد فعالیت به جمله‌ی انسانی برای نمایش */
    public function describe(array $activity): string
    {
        $verbs = [
            'liked' => 'پست را لایک کرد',
            'published' => 'پستی منتشر کرد',
            'commented' => 'برای پستی نظر گذاشت',
        ];

        $verb = $verbs[$activity['verb']] ?? $activity['verb'];
        return ($activity['actor_name'] ?? 'کاربر') . ' ' . $verb . ' (' . $activity['object_type'] . ' #' . $activity['object_id'] . ')';
    }
}
