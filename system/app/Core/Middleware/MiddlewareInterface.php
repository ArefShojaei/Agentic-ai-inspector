<?php

/**
 * قرارداد میدل‌ویر (Middleware Contract)
 * ----------------------------------------
 * هر لایه‌ی پردازشی که درخواست را قبل از کنترلر (و پاسخ را بعد از آن)
 * دستکاری می‌کند باید این قرارداد را پیاده کند.
 *
 * نکته آموزشی (الگوی Decorator / Onion):
 *   هر میدل‌ویر مانند یک «پوشش» دور درخواست عمل می‌کند.
 *   باید $next($request) صدا زده شود تا زنجیره ادامه پیدا کند؛
 *   اگر صدا زده نشود، درخواست همان‌جا متوقف می‌شود (مثلاً رد کاربر مهمان).
 */

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Request;
use App\Core\Response;
use Closure;

interface MiddlewareInterface
{
    public function handle(Request $request, Closure $next): Response;
}
