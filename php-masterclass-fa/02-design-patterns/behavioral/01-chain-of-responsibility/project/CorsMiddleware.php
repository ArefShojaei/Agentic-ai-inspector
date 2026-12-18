<?php

declare(strict_types=1);

/**
 * میدلور CORS — اولین حلقه.
 * اگر درخواست از دامنه‌ی ناشناس بیاید، مستقیم رد می‌شود و بقیه‌ی زنجیره اصلاً اجرا نمی‌شود.
 */
final class CorsMiddleware extends BaseMiddleware
{
    private const ALLOWED_ORIGINS = [
        'https://shop.example',
        'https://app.example',
    ];

    public function handle(Request $request): Response
    {
        echo "  [CORS] بررسی مبدأ: «{$request->origin}»", PHP_EOL;

        if (!in_array($request->origin, self::ALLOWED_ORIGINS, true)) {
            // پاسخ 403 و توقف زنجیره — حلقه‌های بعدی اجرا نمی‌شوند
            return new Response(403, 'خطای CORS: دامنه‌ی مبدأ مجاز نیست.');
        }

        return $this->passToNext($request); // سبز بود؛ به Throttle بسپار
    }
}
