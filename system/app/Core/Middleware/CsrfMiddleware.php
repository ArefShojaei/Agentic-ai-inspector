<?php

/**
 * میدل‌ویر CSRF (Cross-Site Request Forgery)
 * --------------------------------------------
 * حمله: سایت شرور در پس‌زمینه به /api/transfer پست می‌زند در حالی که
 * کوکیِ لاگینِ مرورگرِ کاربر را به‌طور خودکار همراهش می‌فرستد؛
 * نتیجه: عملیاتی که کاربر نمی‌خواست انجام شود!
 *
 * راه‌حل: هر درخواستِ تغییردهنده باید توکنی داشته باشد که فقط خودِ سایت
 * به کاربر داده است. سرور آن را با توکن سشن مقایسه می‌کند.
 *
 * مقایسه با hash_equals (نه !==) انجام می‌شود تا زمانِ مقایسه ثابت بماند
 * و حملات Timing اثری نداشته باشد.
 */

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Request;
use App\Core\Response;
use Closure;

final class CsrfMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, Closure $next): Response
    {
        // فقط برای متدهای «تغییردهنده‌ی وضعیت» توکن لازم است
        if (in_array($request->method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        $token = (string) ($request->input('_token') ?? $request->header('x-csrf-token', ''));
        $expected = $_SESSION['csrf_token'] ?? 'not-set';

        if (!hash_equals($expected, $token)) {
            return Response::json(['error' => 'CSRF token mismatch'], 419);
        }

        return $next($request);
    }
}
