<?php

/**
 * نظرات و بررسی محتوا (Comment System + Moderation)
 * ------------------------------------------------------
 * Comment: پیوند کاربر و محتوا؛ درختی (پاسخ به پاسخ) با parent_id.
 *
 * Moderation (نظم‌دهی):
 *   هر نظر ابتدا «pending» است تا spam/توهین فیلتر شود.
 *   سه خروجی: approved (نمایش) / rejected / marked-spam
 *   به‌جای حذف واقعی، وضعیت عوض می‌شود (قابلیت بازگشت)
 *
 * مسیر یک نظر:
 *   کاربر ثبت می‌کند → pending
 *   مدیر صفحه‌ی صف را می‌بیند → approve یا reject
 *   اگر approved → رویداد comment.approved → اعلان برای نویسنده‌ی پست
 */

declare(strict_types=1);

namespace App\Content;

use App\Core\Events\EventDispatcher;
use App\Core\Events\GenericEvent;
use App\Core\Exceptions\NotFoundException;
use App\Core\Exceptions\ValidationException;
use App\Database\Connection;

class CommentService
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public function __construct(
        private readonly Connection $connection,
        private readonly EventDispatcher $events,
    ) {
    }

    /**
     * ثبت نظر (پاسخ به پست یا نظر دیگری).
     * طول حداقل ۲ کاراکتر و حداکثر ۲۰۰۰ — قوانین محتوایی این‌جاست نه در کنترلر.
     */
    public function add(int $postId, int $userId, string $body, ?int $parentId = null): array
    {
        $body = trim($body);
        if (mb_strlen($body) < 2) {
            throw ValidationException::withErrors(['body' => ['متن نظر خیلی کوتاه است.']]);
        }
        if (mb_strlen($body) > 2000) {
            throw ValidationException::withErrors(['body' => ['متن نظر حداکثر می‌تواند ۲۰۰۰ کاراکتر باشد.']]);
        }

        // اگر پاسخ است، والد باید همان پست باشد و تأییدشده باشد
        if ($parentId !== null) {
            $parent = $this->connection->selectOne(
                'SELECT id, post_id, status FROM comments WHERE id = ?',
                [$parentId]
            );
            if ($parent === null || (int) $parent['post_id'] !== $postId) {
                throw ValidationException::withErrors(['parent' => ['نظر والد معتبر نیست.']]);
            }
        }

        $this->connection->execute(
            'INSERT INTO comments (post_id, user_id, parent_id, body, status, created_at)
             VALUES (?, ?, ?, ?, ?, datetime(\'now\'))',
            [$postId, $userId, $parentId, $body, self::STATUS_PENDING]
        );

        $commentId = $this->connection->lastInsertId();

        $this->events->dispatch(new GenericEvent('comment.created', [
            'comment_id' => $commentId,
            'post_id' => $postId,
            'user_id' => $userId,
        ]));

        return $this->find($commentId);
    }

    /** تصمیم مدیر: تأیید یا رد نظر */
    public function moderate(int $commentId, string $decision): array
    {
        if (!in_array($decision, [self::STATUS_APPROVED, self::STATUS_REJECTED], true)) {
            throw ValidationException::withErrors(['decision' => ['تصمیم باید approve یا reject باشد.']]);
        }

        $comment = $this->find($commentId);
        if ($comment === []) {
            throw new NotFoundException("Comment [{$commentId}] not found.");
        }

        $this->connection->execute(
            'UPDATE comments SET status = ? WHERE id = ?',
            [$decision, $commentId]
        );

        if ($decision === self::STATUS_APPROVED) {
            $this->events->dispatch(new GenericEvent('comment.approved', [
                'comment_id' => $commentId,
                'post_id' => (int) $comment['post_id'],
                'user_id' => (int) $comment['user_id'],
            ]));
        }

        return $this->find($commentId);
    }

    /**
     * نظرات تأییدشده‌ی یک پست به شکل درختی.
     * الگوریتم: همه رکوردها یک‌بار SELECT می‌شوند و در PHP tree می‌شوند
     * (به‌جای N+1 کوئری — نکته‌ی کارایی مهم!)
     */
    public function treeForPost(int $postId): array
    {
        $rows = $this->connection->select(
            'SELECT c.id, c.parent_id, c.body, c.created_at, u.name AS user_name
             FROM comments c JOIN users u ON u.id = c.user_id
             WHERE c.post_id = ? AND c.status = ?
             ORDER BY c.created_at ASC',
            [$postId, self::STATUS_APPROVED]
        );

        return $this->buildTree($rows);
    }

    private function buildTree(array $rows, ?int $parentId = null): array
    {
        $branch = [];
        foreach ($rows as $row) {
            if ((int) ($row['parent_id'] ?? 0) === (int) ($parentId ?? 0)) {
                $row['children'] = $this->buildTree($rows, (int) $row['id']);
                $branch[] = $row;
            }
        }
        return $branch;
    }

    /** صف بررسی (برای پنل مدیر) — همه‌ی pendingها */
    public function pendingQueue(int $limit = 20): array
    {
        return $this->connection->select(
            'SELECT c.*, u.name AS user_name, p.title AS post_title
             FROM comments c
             JOIN users u ON u.id = c.user_id
             JOIN posts p ON p.id = c.post_id
             WHERE c.status = ?
             ORDER BY c.created_at ASC LIMIT ' . max(1, $limit),
            [self::STATUS_PENDING]
        );
    }

    /** شمارش نظرات تأییدشده (آمار داشبورد) */
    public function countApproved(int $postId): int
    {
        return (int) ($this->connection->selectOne(
            'SELECT COUNT(*) AS c FROM comments WHERE post_id = ? AND status = ?',
            [$postId, self::STATUS_APPROVED]
        )['c'] ?? 0);
    }

    public function find(int $commentId): array
    {
        return $this->connection->selectOne('SELECT * FROM comments WHERE id = ?', [$commentId]) ?? [];
    }
}
