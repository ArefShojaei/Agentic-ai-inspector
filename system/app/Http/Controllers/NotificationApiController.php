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
 * کنترلر اعلان‌ها — برای زنگ اعلان اپ/سایت
 */
final class NotificationApiController
{
    public function __construct(
        private readonly NotificationManager $notifier,
    ) {
    }

    /** GET /api/notifications — خوانده‌نشده‌های کاربر جاری */
    public function index(Request $request): Response
    {
        $auth = \App\Core\Application::getInstance()->get(\App\Auth\AuthService::class);
        $user = $auth->userOrFail();

        return Response::json([
            'success' => true,
            'data' => $this->notifier->unread((int) $user['id']),
            'meta' => ['unread_count' => $this->notifier->unreadCount((int) $user['id'])],
        ]);
    }

    /** POST /api/notifications/{id}/read */
    public function markRead(Request $request): Response
    {
        $auth = \App\Core\Application::getInstance()->get(\App\Auth\AuthService::class);
        $user = $auth->userOrFail();

        $this->notifier->markRead((int) $request->param('id'), (int) $user['id']);

        return Response::json(['success' => true, 'message' => 'خوانده شد.']);
    }
}
