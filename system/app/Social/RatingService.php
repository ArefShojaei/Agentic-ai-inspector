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
 * امتیازدهی (Rating System) — یک رأی به ازای هر کاربر/منبع
 */
final class RatingService
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    /**
     * ثبت یا به‌روزرسانی امتیاز (۱ تا ۵).
     * اگر قبلاً رأی داده، score قبلی عوض می‌شود (نه رکورد تازه).
     */
    public function rate(string $resourceType, int $resourceId, int $userId, int $score): array
    {
        if ($score < 1 || $score > 5) {
            throw ValidationException::withErrors(['score' => ['امتیاز باید بین ۱ تا ۵ باشد.']]);
        }

        $this->connection->execute(
            'INSERT INTO ratings (resource_type, resource_id, user_id, score, created_at)
             VALUES (?, ?, ?, ?, datetime(\'now\'))
             ON CONFLICT(resource_type, resource_id, user_id) DO UPDATE SET score = excluded.score',
            [$resourceType, $resourceId, $userId, $score]
        );

        return $this->summary($resourceType, $resourceId);
    }

    /** خلاصه: میانگین و تعداد رأی (مثل «۴.۲ از ۵ — ۱۲۸ رأی») */
    public function summary(string $resourceType, int $resourceId): array
    {
        $row = $this->connection->selectOne(
            'SELECT AVG(score) AS average, COUNT(*) AS votes
             FROM ratings WHERE resource_type = ? AND resource_id = ?',
            [$resourceType, $resourceId]
        );

        return [
            'average' => $row !== null ? round((float) $row['average'], 2) : 0.0,
            'votes' => (int) ($row['votes'] ?? 0),
        ];
    }

    public function scoreBy(string $resourceType, int $resourceId, int $userId): ?int
    {
        $row = $this->connection->selectOne(
            'SELECT score FROM ratings WHERE resource_type = ? AND resource_id = ? AND user_id = ?',
            [$resourceType, $resourceId, $userId]
        );
        return $row === null ? null : (int) $row['score'];
    }
}
