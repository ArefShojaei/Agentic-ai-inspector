<?php

/**
 * میدل‌ویرها (Middleware System)
 * ---------------------------------
 * لایه‌هایی که درخواست را قبل از رسیدن به کنترلر (و پاسخ را بعد از آن) پردازش می‌کنند.
 *
 * زنجیره‌ی اجرا مثل یک پیاز (Onion) است:
 *
 *        Request →  [ Middleware 1 → Middleware 2 → Controller ]
 *        Response ← [ Middleware 1 ← Middleware 2 ← Controller ]
 *
 * یعنی هر میدل‌ویر می‌تواند درخواست را ویرایش/رد کند و پاسخ را هم.
 * مثال‌های واقعی: احراز هویت، جلوگیری از CSRF، محدودسازی نرخ، افزودن هدر امنیتی.
 *
 * قرارداد (Contract):
 *   هر میدل‌ویر این متد را دارد:
 *     handle(Request $request, Closure $next): Response
 *
 * نکته‌ی SOLID:
 *   با این قرارداد، میدل‌ویر جدیدی که می‌نویسی به‌سادگی به زنجیره اضافه می‌شود؛
 *   بدون تغییری در Router یا Controller (OCP).
 */

declare(strict_types=1);

namespace App\Core;

use Closure;
use RuntimeException;

final class MiddlewarePipeline
{
    public function __construct(
        private readonly \App\Core\Contracts\ContainerInterface $container
    ) {
    }

    /**
     * عبور درخواست از زنجیره‌ی میدل‌ویرها و رسیدن به هسته (کنترلر).
     *
     * @param array $middlewareNames لیست نام کلاس‌های میدل‌ویر
     * @param Closure $core عملیات اصلی (فراخوانی کنترلر)
     */
    public function send(Request $request, array $middlewareNames, Closure $core): Response
    {
        $pipeline = array_reduce(
            array_reverse($middlewareNames),
            $this->carry(),
            $this->prepareCore($core)
        );

        return $pipeline($request);
    }

    /**
     * ساخت Closure هسته: $request => $core($request)
     */
    private function prepareCore(Closure $core): Closure
    {
        return static fn(Request $request): Response => $core($request);
    }

    /**
     * لایه‌کننده‌ی میدل‌ویرها: هر لایه، لایه‌ی داخلی را فرا می‌خواند.
     */
    private function carry(): Closure
    {
        $container = $this->container;

        return static function (Closure $next, string $middlewareName) use ($container): Closure {
            return static function (Request $request) use ($container, $middlewareName, $next): Response {
                $middleware = $container->get($middlewareName);

                if (!method_exists($middleware, 'handle')) {
                    throw new RuntimeException("Middleware [{$middlewareName}] must implement handle().");
                }

                return $middleware->handle($request, $next);
            };
        };
    }
}
