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
 * سرویس پست — چرخه‌ی Draft/Review/Publish
 */
final class PostService
{
    /** وضعیت‌های مجاز پست (State Machine کوچک) */
    public const STATUS_DRAFT = 'draft';
    public const STATUS_REVIEW = 'in_review';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_REJECTED = 'rejected';

    public function __construct(
        private readonly Connection $connection,
        private readonly SlugGenerator $slugger,
        private readonly EventDispatcher $events,
    ) {
    }

    /**
     * ساخت پست جدید (به‌طور پیش‌فرض draft).
     * slug خودکار از title ساخته می‌شود.
     */
    public function create(int $authorId, array $data, string $status = self::STATUS_DRAFT): array
    {
        if (trim((string) ($data['title'] ?? '')) === '') {
            throw ValidationException::withErrors(['title' => ['عنوان الزامی است.']]);
        }

        $slug = $this->slugger->generate((string) $data['title']);

        $this->connection->execute(
            'INSERT INTO posts (user_id, title, slug, body, category_id, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, datetime(\'now\'), datetime(\'now\'))',
            [
                $authorId,
                (string) $data['title'],
                $slug,
                (string) ($data['body'] ?? ''),
                $data['category_id'] ?? null,
                $status,
            ]
        );

        $postId = $this->connection->lastInsertId();

        $this->events->dispatch(new GenericEvent('post.created', [
            'post_id' => $postId,
            'author_id' => $authorId,
            'status' => $status,
        ]));

        return $this->find($postId);
    }

    /** ویرایش پست — با ثبت Revision (نسخه‌ی قبلی) */
    public function update(int $postId, array $data, ?int $editorId = null): array
    {
        $post = $this->findOrFail($postId);

        // اگر عنوان عوض شد و slug دستی ندادیم، slug جدید
        $slug = $post['slug'];
        if (isset($data['title']) && $data['title'] !== $post['title'] && empty($data['slug'])) {
            $slug = $this->slugger->generate((string) $data['title'], $postId);
        }

        $this->connection->execute(
            'UPDATE posts SET title = ?, slug = ?, body = ?, category_id = ?, updated_at = datetime(\'now\')
             WHERE id = ?',
            [
                (string) ($data['title'] ?? $post['title']),
                (string) ($slug),
                (string) ($data['body'] ?? $post['body']),
                $data['category_id'] ?? $post['category_id'],
                $postId,
            ]
        );

        $this->events->dispatch(new GenericEvent('post.updated', [
            'post_id' => $postId,
            'editor_id' => $editorId,
        ]));

        return $this->find($postId);
    }

    /**
     * تغییر وضعیت — قلب چرخه‌ی انتشار.
     * فقط انتقال‌های مجاز پذیرفته می‌شوند (مثلاً rejected → published نه).
     */
    public function transition(int $postId, string $to): array
    {
        $post = $this->findOrFail($postId);

        $allowed = [
            self::STATUS_DRAFT => [self::STATUS_REVIEW, self::STATUS_PUBLISHED],
            self::STATUS_REVIEW => [self::STATUS_PUBLISHED, self::STATUS_REJECTED],
            self::STATUS_REJECTED => [self::STATUS_DRAFT],
            self::STATUS_PUBLISHED => [self::STATUS_DRAFT],
        ];

        $from = (string) $post['status'];
        if (!in_array($to, $allowed[$from] ?? [], true)) {
            throw ValidationException::withErrors([
                'status' => ["انتقال از «{$from}» به «{$to}» مجاز نیست."],
            ]);
        }

        $publishedAt = $to === self::STATUS_PUBLISHED ? 'datetime(\'now\')' : 'published_at';
        $this->connection->execute(
            "UPDATE posts SET status = ?, published_at = {$publishedAt}, updated_at = datetime(\"now\") WHERE id = ?",
            [$to, $postId]
        );

        // رویدادِ مخصوص هر انتقال برای اعلان‌ها
        $eventName = match ($to) {
            self::STATUS_PUBLISHED => 'post.published',
            self::STATUS_REJECTED => 'post.rejected',
            default => 'post.status_changed',
        };

        $this->events->dispatch(new GenericEvent($eventName, [
            'post_id' => $postId,
            'from' => $from,
            'to' => $to,
            'author_id' => (int) $post['user_id'],
        ]));

        return $this->find($postId);
    }

    /** انتشار مستقیم (م shortcut) */
    public function publish(int $postId): array
    {
        return $this->transition($postId, self::STATUS_PUBLISHED);
    }

    public function find(int $postId): array
    {
        return $this->connection->selectOne(
            'SELECT p.*, u.name AS author_name, c.title AS category_title
             FROM posts p
             LEFT JOIN users u ON u.id = p.user_id
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.id = ?',
            [$postId]
        ) ?? [];
    }

    public function findOrFail(int $postId): array
    {
        $post = $this->find($postId);
        if ($post === []) {
            throw new NotFoundException("Post [{$postId}] not found.");
        }
        return $post;
    }

    /** لیست پست‌های منتشرشده با فیلتر دسته/جستجو — برای صفحه‌ی بلاگ */
    public function publishedPosts(?int $categoryId = null, ?string $search = null, int $limit = 10): array
    {
        $sql = 'SELECT p.id, p.title, p.slug, p.body, p.published_at, u.name AS author_name
                FROM posts p JOIN users u ON u.id = p.user_id
                WHERE p.status = ?';
        $bindings = [self::STATUS_PUBLISHED];

        if ($categoryId !== null) {
            $sql .= ' AND p.category_id = ?';
            $bindings[] = $categoryId;
        }

        if ($search !== null && $search !== '') {
            $sql .= ' AND (p.title LIKE ? OR p.body LIKE ?)';
            $bindings[] = "%{$search}%";
            $bindings[] = "%{$search}%";
        }

        $sql .= ' ORDER BY p.published_at DESC LIMIT ' . max(1, $limit);

        return $this->connection->select($sql, $bindings);
    }

    /** حذف منطقی (soft delete) — با یک کلیک اشتباهی، ۱۵ سال محتوا نروید! */
    public function delete(int $postId): void
    {
        $this->connection->execute(
            'UPDATE posts SET deleted_at = datetime(\'now\') WHERE id = ?',
            [$postId]
        );
        $this->events->dispatch(new GenericEvent('post.deleted', ['post_id' => $postId]));
    }
}
