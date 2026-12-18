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

/**
 * تاریخچه‌ی نسخه‌ها (Revision System) — مثل Google Docs / ویکی‌پدیا
 *
 * قبل از هر ویرایش پست، وضعیت فعلی در post_revisions ذخیره می‌شود؛
 * یعنی همیشه می‌توان به نسخه‌ی قبل «rollback» کرد.
 */
final class RevisionService
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    /** ذخیره‌ی snapshot قبل از تغییر */
    public function snapshot(int $postId, string $title, string $body, ?int $editorId): int
    {
        $this->connection->execute(
            'INSERT INTO post_revisions (post_id, title, body, editor_id, created_at)
             VALUES (?, ?, ?, ?, datetime(\'now\'))',
            [$postId, $title, $body, $editorId]
        );

        return $this->connection->lastInsertId();
    }

    /** لیست نسخه‌ها (جدیدترین اول) */
    public function history(int $postId): array
    {
        return $this->connection->select(
            'SELECT r.id, r.title, r.body, r.created_at, u.name AS editor_name
             FROM post_revisions r LEFT JOIN users u ON u.id = r.editor_id
             WHERE r.post_id = ? ORDER BY r.id DESC',
            [$postId]
        );
    }

    /** آخرین snapshot قبل از ویرایش‌های اخیر — برای دکمه‌ی Undo */
    public function latest(int $postId): ?array
    {
        return $this->connection->selectOne(
            'SELECT * FROM post_revisions WHERE post_id = ? ORDER BY id DESC LIMIT 1',
            [$postId]
        );
    }
}
