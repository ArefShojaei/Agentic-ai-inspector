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
 * ذخیره‌ی مطالب (Bookmark System)
 */
final class BookmarkService
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    public function bookmark(int $postId, int $userId): void
    {
        $this->connection->execute(
            'INSERT OR IGNORE INTO bookmarks (post_id, user_id, created_at) VALUES (?, ?, datetime(\'now\'))',
            [$postId, $userId]
        );
    }

    public function remove(int $postId, int $userId): void
    {
        $this->connection->execute(
            'DELETE FROM bookmarks WHERE post_id = ? AND user_id = ?',
            [$postId, $userId]
        );
    }

    /** لیست ذخیره‌شده‌های کاربر — صفحه‌ی Saved در اینستاگرام */
    public function forUser(int $userId): array
    {
        return $this->connection->select(
            'SELECT p.id, p.title, p.slug, b.created_at AS saved_at
             FROM bookmarks b JOIN posts p ON p.id = b.post_id
             WHERE b.user_id = ? AND p.deleted_at IS NULL
             ORDER BY b.created_at DESC',
            [$userId]
        );
    }

    public function hasBookmarked(int $postId, int $userId): bool
    {
        return $this->connection->selectOne(
            'SELECT 1 FROM bookmarks WHERE post_id = ? AND user_id = ?',
            [$postId, $userId]
        ) !== null;
    }
}
