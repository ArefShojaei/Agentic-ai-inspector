<?php

/**
 * ماژول کاربران (Users) — الگوی Repository + Service
 * ------------------------------------------------------
 * سه لایه‌ی جداسازی مسئولیت (نمونه‌ی واقعی SRP):
 *
 *   UserProfileRepository → فقط SQL (دسترسی به داده)
 *   ProfileService        → فقط منطق کسب‌وکار (ولیدیشن، قوانین)
 *   Controller (در دمو)   → فقط HTTP (فراخوانی سرویس)
 *
 * چرا Repository وقتی Model داریم؟
 *   Model (Active Record) برای CRUD ساده خوب است؛
 *   ولی Repository: تست‌پذیر (interface را mock کن)،
 *   قابل تعویض (SQLite → MongoDB بدون تغییر سرویس) و مرز واضح دارد.
 *
 * موجودیت‌های این ماژول: Profile, Account, Follow
 */

declare(strict_types=1);

namespace App\Users;

use App\Core\Exceptions\NotFoundException;
use App\Core\Exceptions\ValidationException;
use App\Database\Connection;

/**
 * سیستم دنبال‌کردن (Follow System) — مثل Instagram/Twitter
 *
 * ساختار داده:
 *   followers: follower_id → من دنبال‌کننده‌ی کی هستم
 *              following_id → من کی را دنبال می‌کنم
 *
 * مفاهیم:
 *   follower  = دنبال‌کننده (من دنبال تو می‌کنم)
 *   following = دنبال‌شونده (تو دنبال‌کننده‌ی من هستی)
 *   این رابطه متقارن نیست! (a→b یعنی b→a نیست)
 */
final class FollowService
{
    public function __construct(
        private readonly Connection $connection,
        private readonly \App\Core\Events\EventDispatcher $events,
    ) {
    }

    /**
     * دنبال کردن یک کاربر.
     * رویداد user.followed منتشر می‌شود → ماژول Notification گوش می‌دهد.
     */
    public function follow(int $followerId, int $followingId): void
    {
        if ($followerId === $followingId) {
            throw ValidationException::withErrors(['user' => ['نمی‌توانی خودت را دنبال کنی!']]);
        }

        $exists = $this->connection->selectOne(
            'SELECT 1 FROM follows WHERE follower_id = ? AND following_id = ?',
            [$followerId, $followingId]
        );

        if ($exists === null) {
            $this->connection->execute(
                'INSERT INTO follows (follower_id, following_id, created_at) VALUES (?, ?, datetime(\'now\'))',
                [$followerId, $followingId]
            );

            $this->events->dispatch(new \App\Core\Events\GenericEvent('user.followed', [
                'follower_id' => $followerId,
                'following_id' => $followingId,
            ]));
        }
        // دنبال تکراری خطا نیست — idempotent (رفتار ایمن)
    }

    /** لغو دنبال کردن (idempotent) */
    public function unfollow(int $followerId, int $followingId): void
    {
        $this->connection->execute(
            'DELETE FROM follows WHERE follower_id = ? AND following_id = ?',
            [$followerId, $followingId]
        );
    }

    /** آیا a کاربرِ b را دنبال می‌کند؟ */
    public function isFollowing(int $followerId, int $followingId): bool
    {
        return $this->connection->selectOne(
            'SELECT 1 FROM follows WHERE follower_id = ? AND following_id = ?',
            [$followerId, $followingId]
        ) !== null;
    }

    /** لیست دنبال‌کننده‌های کاربر */
    public function followers(int $userId): array
    {
        return $this->connection->select(
            'SELECT u.id, u.name FROM follows f
             JOIN users u ON u.id = f.follower_id
             WHERE f.following_id = ?',
            [$userId]
        );
    }

    /** لیست کسانی که کاربر دنبال می‌کند */
    public function following(int $userId): array
    {
        return $this->connection->select(
            'SELECT u.id, u.name FROM follows f
             JOIN users u ON u.id = f.following_id
             WHERE f.follower_id = ?',
            [$userId]
        );
    }

    /** آمار پروفایل مثل اینستاگرام: posts / followers / following */
    public function stats(int $userId): array
    {
        $posts = (int) ($this->connection->selectOne(
            'SELECT COUNT(*) AS c FROM posts WHERE user_id = ? AND status = "published"',
            [$userId]
        )['c'] ?? 0);

        $followers = (int) ($this->connection->selectOne(
            'SELECT COUNT(*) AS c FROM follows WHERE following_id = ?',
            [$userId]
        )['c'] ?? 0);

        $following = (int) ($this->connection->selectOne(
            'SELECT COUNT(*) AS c FROM follows WHERE follower_id = ?',
            [$userId]
        )['c'] ?? 0);

        return ['posts' => $posts, 'followers' => $followers, 'following' => $following];
    }
}
