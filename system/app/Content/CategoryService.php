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
 * دسته‌بندی‌ها (Category System) — ساختار درختی ساده با parent_id
 */
final class CategoryService
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    public function create(string $title, ?int $parentId = null): array
    {
        $slug = Str::slug($title);

        $this->connection->execute(
            'INSERT INTO categories (title, slug, parent_id, created_at) VALUES (?, ?, ?, datetime(\'now\'))',
            [$title, $slug, $parentId]
        );

        return ['id' => $this->connection->lastInsertId(), 'title' => $title, 'slug' => $slug, 'parent_id' => $parentId];
    }

    /** همه با ساختار تو در تو (tree) — برای منوی سایت */
    public function tree(): array
    {
        $all = $this->connection->select('SELECT * FROM categories ORDER BY title');
        return $this->buildTree($all, null);
    }

    private function buildTree(array $all, ?int $parentId): array
    {
        $branch = [];
        foreach ($all as $item) {
            if ((int) ($item['parent_id'] ?? 0) === (int) ($parentId ?? 0)) {
                $item['children'] = $this->buildTree($all, (int) $item['id']);
                $branch[] = $item;
            }
        }
        return $branch;
    }
}
