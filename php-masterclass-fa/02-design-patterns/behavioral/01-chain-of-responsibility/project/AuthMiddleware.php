<?php

declare(strict_types=1);

/**
 * میدلور احراز هویت — بررسی توکن کاربر.
 */
final class AuthMiddleware extends BaseMiddleware
{
    /** توکن => نام کاربر — در پروژه‌ی واقعی از دیتابیس می‌آید */
    private const VALID_TOKENS = [
        'token-sara-123' => 'سارا',
        'token-ali-456' => 'علی',
    ];

    public function handle(Request $request): Response
    {
        echo '  [Auth] بررسی توکن: ' . ($request->token !== '' ? 'دارد' : 'ندارد'), PHP_EOL;

        if (!isset(self::VALID_TOKENS[$request->token])) {
            return new Response(401, 'خطای Auth: توکن نامعتبر یا ارسال‌نشده.');
        }

        $user = self::VALID_TOKENS[$request->token];
        echo "  [Auth] کاربر شناسایی شد: «{$user}»", PHP_EOL;

        return $this->passToNext($request); // سبز بود؛ به Handler نهایی بسپار
    }
}
