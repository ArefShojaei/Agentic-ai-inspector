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
 * سیستم لایک (Like System)
 *
 * جدول post_likes کلید یونیک (post_id, user_id) دارد؛
 * یعنی دوبار لایک غیرممکن است و در سطح دیتابیس تضمین می‌شود.
 */
final class LikeService
{
    public function __construct(
        private readonly Connection $connection,
        private readonly EventDispatcher $events,
    ) {
    }

    /** لایک — اگر قبلاً لایک بوده، خطا نیست (idempotent) */
    public function like(int $postId, int $userId): void
    {
        $affected = $this->connection->execute(
            'INSERT OR IGNORE INTO post_likes (post_id, user_id, created_at) VALUES (?, ?, datetime(\'now\'))',
            [$postId, $userId]
        );

        // فقط اگر واقعاً درج شد رویداد بده (تأثیر واقعی، نه تکراری)
        if ($affected > 0) {
            $post = $this->connection->selectOne('SELECT user_id FROM posts WHERE id = ?', [$postId]);

            $this->events->dispatch(new GenericEvent('post.liked', [
                'post_id' => $postId,
                'user_id' => $userId,
                'post_author_id' => (int) ($post['user_id'] ?? 0),
            ]));
        }
    }

    /** حذف لایک (unlike) */
    public function unlike(int $postId, int $userId): void
    {
        $this->connection->execute(
            'DELETE FROM post_likes WHERE post_id = ? AND user_id = ?',
            [$postId, $userId]
        );
    }

    /** Toggle — مثل قلب اینستاگرام: یک کلیک لایک، کلیک بعدی آنلایک */
    public function toggle(int $postId, int $userId): bool
    {
        if ($this->hasLiked($postId, $userId)) {
            $this->unlike($postId, $userId);
            return false;
        }

        $this->like($postId, $userId);
        return true;
    }

    public function hasLiked(int $postId, int $userId): bool
    {
        return $this->connection->selectOne(
            'SELECT 1 FROM post_likes WHERE post_id = ? AND user_id = ?',
            [$postId, $userId]
        ) !== null;
    }

    /** شمارش لایک‌های یک پست (برای نمایش ۱۲k) */
    public function countForPost(int $postId): int
    {
        return (int) ($this->connection->selectOne(
            'SELECT COUNT(*) AS c FROM post_likes WHERE post_id = ?',
            [$postId]
        )['c'] ?? 0);
    }
}
