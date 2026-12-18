<?php

/**
 * کنترلرهای HTTP (HTTP Controllers)
 * -------------------------------------
 * لایه‌ی نازک HTTP: request را می‌گیرد، سرویس را صدا می‌زند، پاسخ JSON می‌سازد.
 * هیچ منطق کسب‌وکاری این‌جا نیست — همه‌چیز در Serviceهاست (SRP).
 *
 * نکته‌ی API طراحی:
 *   پاسخ استاندارد: { success: bool, data: {...}, meta: {...} }
 *   خطاها از Exception Handler می‌آیند: { success: false, message: ... }
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Exceptions\AuthenticationException;
use App\Core\Request;
use App\Core\Response;
use App\Notification\NotificationManager;

/**
 * کنترلر پست‌ها — نمونه‌ی endpointهای REST
 */
final class PostApiController
{
    public function __construct(
        private readonly \App\Content\PostService $posts,
        private readonly \App\Content\SeoService $seo,
        private readonly NotificationManager $notifier,
    ) {
    }

    /** GET /api/posts — لیست پست‌های منتشرشده */
    public function index(Request $request): Response
    {
        $posts = $this->posts->publishedPosts(
            categoryId: $request->queryParam('category') !== null ? (int) $request->queryParam('category') : null,
            search: $request->queryParam('q') !== null ? (string) $request->queryParam('q') : null,
            limit: 10,
        );

        return Response::json([
            'success' => true,
            'data' => $posts,
            'meta' => ['count' => count($posts)],
        ]);
    }

    /** GET /api/posts/{id} — نمایش یک پست + SEO meta */
    public function show(Request $request): Response
    {
        $post = $this->posts->findOrFail((int) $request->param('id'));

        return Response::json([
            'success' => true,
            'data' => $post,
            'meta' => ['seo' => $this->seo->metaForPost($post)],
        ]);
    }

    /**
     * POST /api/posts — ساخت پست (نیازمند لاگین).
     * نمونه‌ی Auth در کنترلر — userOrFail یا 401.
     */
    public function store(Request $request): Response
    {
        /** @var \App\Auth\AuthService $auth */
        $auth = \App\Core\Application::getInstance()->get(\App\Auth\AuthService::class);
        $user = $auth->userOrFail(); // مهمان → AuthenticationException (401)

        // اعتبارسنجی داده‌ی ورودی
        $validated = \App\Utils\Validator::make($request->body, [
            'title' => 'required|min:3',
        ]);

        $post = $this->posts->create((int) $user['id'], $validated);

        return Response::json([
            'success' => true,
            'data' => $post,
            'message' => 'پست با موفقیت ساخته شد (draft).',
        ], 201);
    }
}
