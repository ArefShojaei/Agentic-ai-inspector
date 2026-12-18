<?php

declare(strict_types=1);

/**
 * میدلور Throttle — محدودکننده‌ی نرخ درخواست (Rate Limit).
 * هر IP حداکثر LIMIT درخواست مجاز است.
 */
final class ThrottleMiddleware extends BaseMiddleware
{
    private const LIMIT = 3;

    /** شمارنده‌ی درخواست‌ها به تفکیک IP — در پروژه‌ی واقعی: Redis */
    private static array $hits = [];

    public function handle(Request $request): Response
    {
        self::$hits[$request->ip] = (self::$hits[$request->ip] ?? 0) + 1;

        echo '  [Throttle] درخواست شماره‌ی ' . self::$hits[$request->ip]
            . " برای IP «{$request->ip}»", PHP_EOL;

        if (self::$hits[$request->ip] > self::LIMIT) {
            return new Response(429, 'خطای Throttle: بیش از حد مجاز، کمی صبر کنید.');
        }

        return $this->passToNext($request); // به Auth بسپار
    }
}
