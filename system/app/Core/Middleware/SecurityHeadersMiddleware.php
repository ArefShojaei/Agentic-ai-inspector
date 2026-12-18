<?php

/**
 * میدل‌ویر هدرهای امنیتی (Security Headers)
 * --------------------------------------------
 * به همه‌ی پاسخ‌ها هدرهای امنیتی استاندارد را اضافه می‌کند:
 *
 *   X-Frame-Options: DENY             → جلوی جاسازی صفحه در iframe (کلیک‌جکینگ)
 *   X-Content-Type-Options: nosniff   → مرورگر حدس زدن نوع محتوا را متوقف می‌کند
 *   Referrer-Policy                   → اطلاعات مسیرِ سایت مبدأ را محدود می‌کند
 *
 * این‌ها جزو اولین چیزهایی هستند که ابزارهایی مثل securityheaders.com چک می‌کنند.
 */

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Request;
use App\Core\Response;
use Closure;

final class SecurityHeadersMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response
            ->withHeader('X-Frame-Options', 'DENY')
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        return $response;
    }
}
