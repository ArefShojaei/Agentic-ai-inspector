<?php

declare(strict_types=1);

/**
 * حلقه‌ی پایانی زنجیره — معادل Controller در فریم‌ورک‌ها.
 * اگر همه‌ی میدلورها سبز شدند، اینجا منطق اصلی برنامه اجرا می‌شود.
 */
final class FinalHandler implements Middleware
{
    public function handle(Request $request): Response
    {
        // منطق اصلی برنامه: پاسخ به مسیر درخواستی
        return new Response(200, "پاسخ «{$request->path}»: لیست محصولات با موفقیت دریافت شد.");
    }
}
