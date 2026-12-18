<?php

/**
 * سیستم محتوا (Content System) — قلب هر CMS
 * -----------------------------------------------
 * یک پست از تولد تا انتشار این چرخه را طی می‌کند:
 *
 *   draft → in_review → published
 *     ↑        ↓ (رد)    ↓
 *     ←←←← rejected
 *
 * هر انتقال وضعیت (PostStatus) رویداد منتشر می‌کند تا ماژول‌های
 * دیگر (اعلان، آمار، کش) خودشان را به‌روز کنند.
 *
 * موجودیت‌ها:
 *   PostService   → منطق اصلی (SRP: فقط پست)
 *   SlugGenerator → آدرس یکتای SEO
 *   SeoService    → متا تگ‌ها (title/description/OG)
 *   TagService    → برچسب‌گذاری و جستجو با tag
 *   CommentService→ نظرات +Moderation
 *   RevisionService→ نسخه‌بندی محتوا (مثل ویکی‌پدیا)
 */

declare(strict_types=1);

namespace App\Content;

use App\Core\Events\EventDispatcher;
use App\Core\Events\GenericEvent;
use App\Core\Exceptions\AuthorizationException;
use App\Core\Exceptions\NotFoundException;
use App\Core\Exceptions\ValidationException;
use App\Database\Connection;
use App\Utils\Str;

/**
 * برچسب‌ها (Tag System) — رابطه‌ی many-to-many با جدول میانی
 */
final class TagService
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    /** ثبت tag (idempotent) و برگرداندن id آن */
    public function firstOrCreate(string $name): int
    {
        $existing = $this->connection->selectOne('SELECT id FROM tags WHERE name = ?', [$name]);
        if ($existing !== null) {
            return (int) $existing['id'];
        }

        $this->connection->execute(
            'INSERT INTO tags (name, slug, created_at) VALUES (?, ?, datetime(\'now\'))',
            [$name, Str::slug($name)]
        );

        return $this->connection->lastInsertId();
    }

    /**
     * اتصال برچسب‌ها به پست —
     * آرایه‌ی ورودی مثل ['php', 'backend'] هم string مپ می‌شود هم id.
     */
    public function syncPostTags(int $postId, array $tagNames): void
    {
        $this->connection->execute('DELETE FROM post_tag WHERE post_id = ?', [$postId]);

        $tagNames = array_unique(array_map(
            static fn(string $t): string => trim(mb_strtolower($t)),
            $tagNames
        ));

        foreach ($tagNames as $name) {
            if ($name === '') {
                continue;
            }
            $tagId = $this->firstOrCreate($name);
            $this->connection->execute(
                'INSERT OR IGNORE INTO post_tag (post_id, tag_id) VALUES (?, ?)',
                [$postId, $tagId]
            );
        }
    }

    /** پست‌های یک برچسب — صفحه‌ی /tags/php */
    public function postsForTag(string $tagName, int $limit = 10): array
    {
        return $this->connection->select(
            'SELECT p.id, p.title, p.slug FROM posts p
             JOIN post_tag pt ON pt.post_id = p.id
             JOIN tags t ON t.id = pt.tag_id
             WHERE t.name = ? AND p.status = "published"
             ORDER BY p.published_at DESC LIMIT ' . max(1, $limit),
            [$tagName]
        );
    }

    /** برچسب‌های یک پست */
    public function tagsForPost(int $postId): array
    {
        return $this->connection->select(
            'SELECT t.name, t.slug FROM tags t
             JOIN post_tag pt ON pt.tag_id = t.id
             WHERE pt.post_id = ?',
            [$postId]
        );
    }

    /** «برچسب‌های داغ» — پرتکرارترین‌ها برای ابر برچسب (Tag Cloud) */
    public function popular(int $limit = 10): array
    {
        return $this->connection->select(
            'SELECT t.name, COUNT(pt.post_id) AS usage_count FROM tags t
             JOIN post_tag pt ON pt.tag_id = t.id
             GROUP BY t.id ORDER BY usage_count DESC LIMIT ' . max(1, $limit)
        );
    }
}
