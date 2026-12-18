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
 * ساخت Slug یکتا و SEO-friendly:
 *   «آموزش PHP از صفر» → «آموزش-php-از-صفر»
 *   اگر تکراری بود → «...-2» ، «...-3»
 */
final class SlugGenerator
{
    public function __construct(
        private readonly Connection $connection,
        private readonly string $table = 'posts',
        private readonly string $column = 'slug',
    ) {
    }

    public function generate(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
        if ($base === '') {
            $base = 'post-' . Str::random(6);
        }

        $slug = $base;
        $counter = 2;

        while ($this->exists($slug, $ignoreId)) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function exists(string $slug, ?int $ignoreId): bool
    {
        $sql = "SELECT 1 FROM {$this->table} WHERE {$this->column} = ?";
        $bindings = [$slug];

        if ($ignoreId !== null) {
            $sql .= ' AND id != ?';
            $bindings[] = $ignoreId;
        }

        return $this->connection->selectOne($sql, $bindings) !== null;
    }
}
