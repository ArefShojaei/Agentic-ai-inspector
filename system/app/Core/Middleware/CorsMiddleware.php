<?php

/**
 * میدل‌ویر CORS (Cross-Origin Resource Sharing)
 * ------------------------------------------------
 * سناریو: فرانت روی https://app.example و API روی https://api.example است.
 * مرورگر به‌صورت پیش‌فرض درخواست متقاطع را مسدود می‌کند (Same-Origin Policy).
 *
 * CORS یعنی: سرور با هدرهای Access-Control-* به مرورگر اجازه‌ی عبور می‌دهد.
 *
 * برای متدهای خطرناک (PUT/DELETE/…) مرورگر اول یک درخواست «preflight»
 * با متد OPTIONS می‌فرستد؛ این میدل‌ویر پاسخ همان را می‌دهد.
 *
 * نکته‌ی امنیتی:
 *   در محیط production مقدار * را با دامنه‌های واقعی خود جایگزین کنید.
 */

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Request;
use App\Core\Response;
use Closure;

final class CorsMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly string $allowedOrigin = '*',
        private readonly array $allowedMethods = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        // پاسخ سریع به درخواست پیش‌پردازش (preflight)
        if ($request->method === 'OPTIONS') {
            return $this->preflightResponse();
        }

        return $next($request)
            ->withHeader('Access-Control-Allow-Origin', $this->allowedOrigin)
            ->withHeader('Access-Control-Allow-Methods', implode(', ', $this->allowedMethods));
    }

    private function preflightResponse(): Response
    {
        return Response::noContent()
            ->withHeader('Access-Control-Allow-Origin', $this->allowedOrigin)
            ->withHeader('Access-Control-Allow-Methods', implode(', ', $this->allowedMethods))
            ->withHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-CSRF-Token')
            ->withHeader('Access-Control-Max-Age', '86400');
    }
}
