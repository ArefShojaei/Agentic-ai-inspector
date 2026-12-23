<?php

declare(strict_types=1);

namespace Cores\Architecture;

use Closure;

/**
 * Pipeline لایه‌ای — همان چیزی که «middleware» در لاراول است:
 *
 *   request → [M1 → [M2 → [controller]]]
 *
 * هر لایه می‌تواند قبل از ادامه کار کند و بعد از پاسخ (اگر next را صدا بزند
 * و از خروجی استفاده کند) دوباره کار کند — مثل پیازی که باز و بسته می‌شود.
 */
final class Pipeline
{
    /** @param array<int, callable(Request, callable): Response> $layers */
    public function __construct(
        private readonly array $layers,
    ) {
    }

    /**
     * @param Closure(Request): Response $core اکشن نهایی
     */
    public function handle(Request $request, Closure $core): Response
    {
        $next = $core;

        // لایه‌ها را از آخر به اول wrap می‌کنیم → اجرای به‌ترتیب
        foreach (array_reverse($this->layers) as $layer) {
            $next = fn (Request $req): Response => $layer($req, $next);
        }

        return $next($request);
    }
}
