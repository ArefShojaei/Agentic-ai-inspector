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
 * سرویس SEO — متا داده‌های موتور جستجو
 */
final class SeoService
{
    /**
     * ساخت بسته‌ی متا تگ از یک پست.
     * title و description اگر نباشند، از محتوا ساخته می‌شوند.
     */
    public function metaForPost(array $post): array
    {
        $title = (string) ($post['seo_title'] !== '' && isset($post['seo_title']) ? $post['seo_title'] : $post['title']);
        $description = (string) ($post['seo_description'] ?? Str::limit(strip_tags((string) $post['body']), 160, ''));

        return [
            'title' => $title,
            'description' => trim($description),
            'canonical' => '/posts/' . ($post['slug'] ?? $post['id']),
            'open_graph' => [
                'og:title' => $title,
                'og:description' => Str::limit($description, 200, ''),
                'og:type' => 'article',
            ],
            'robots' => ($post['status'] ?? '') === 'published' ? 'index,follow' : 'noindex,nofollow',
        ];
    }

    /** رندر HTML متاها (برای layout سایت) */
    public function renderMetaTags(array $meta): string
    {
        $html = "<title>" . htmlspecialchars($meta['title'], ENT_QUOTES, 'UTF-8') . "</title>\n";
        $html .= '<meta name="description" content="' . htmlspecialchars($meta['description'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        $html .= '<link rel="canonical" href="' . htmlspecialchars($meta['canonical'], ENT_QUOTES, 'UTF-8') . '">' . "\n";

        foreach ($meta['open_graph'] as $property => $content) {
            $html .= '<meta property="' . $property . '" content="' . htmlspecialchars((string) $content, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }

        $html .= '<meta name="robots" content="' . $meta['robots'] . '">';

        return $html;
    }
}
