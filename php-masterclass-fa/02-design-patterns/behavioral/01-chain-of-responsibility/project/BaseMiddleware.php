<?php

declare(strict_types=1);

/** کلاس پایه‌ی میدلورها: حلقه‌ی بعدی را نگه می‌دارد */
abstract class BaseMiddleware implements Middleware
{
    public function __construct(
        protected readonly ?Middleware $next = null, // null یعنی آخرین حلقه
    ) {
    }

    /** پاس‌دادن درخواست به حلقه‌ی بعدی */
    protected function passToNext(Request $request): Response
    {
        return $this->next?->handle($request)
            ?? new Response(500, 'زنجیره به‌طور ناقص بسته شده است.');
    }
}
