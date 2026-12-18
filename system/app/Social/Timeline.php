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
 * تایم‌لاین پست‌ها (Timeline System)
 *
 * تفاوت با ActivityFeed:
 *   ActivityFeed = رخدادها («X لایک کرد»)
 *   Timeline     = خودِ پست‌ها از کسانی که دنبال می‌کنم
 *
 * با cursor pagination (در ماژول Database) برای اسکرول بی‌نهایت.
 */
final class Timeline
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    /**
     * پست‌های دنبال‌شده‌ها + پست‌های خودم.
     * ORDER BY id DESC یعنی جدیدترین اول (بدون پیچیدگی الگوریتمی).
     */
    public function homeTimeline(int $userId, ?int $lastSeenId = null, int $limit = 15): array
    {
        $sql = 'SELECT p.id, p.title, p.slug, p.published_at, u.name AS author_name
                FROM posts p JOIN users u ON u.id = p.user_id
                WHERE p.status = "published" AND p.deleted_at IS NULL
                  AND (p.user_id = ? OR p.user_id IN (SELECT following_id FROM follows WHERE follower_id = ?))';
        $bindings = [$userId, $userId];

        if ($lastSeenId !== null) {
            $sql .= ' AND p.id < ?';
            $bindings[] = $lastSeenId;
        }

        $sql .= ' ORDER BY p.id DESC LIMIT ' . max(1, $limit);

        return $this->connection->select($sql, $bindings);
    }
}
