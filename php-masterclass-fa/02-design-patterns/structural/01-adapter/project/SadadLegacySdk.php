<?php

declare(strict_types=1);

/**
 * سازگارشده‌ی ۱ (Adaptee): SDK قدیمی «سداد» — از سال ۱۳۹۴ بی‌تغییر مانده!
 * رابطش با قراردادِ ما هیچ سنخیتی ندارد: متدهای متفاوت، واحد تومان، خروجی آرایه‌ای.
 * فرض ما: نمی‌توانیم (و نباید) داخل کدِ قدیمی دست ببریم.
 */
final class SadadLegacySdk
{
    /** شروع پرداخت؛ مبلغ به «تومان»! خروجی آرایه‌ی خام */
    public function startPayment(int $toman, string $payerPhone): array
    {
        // شبیه‌سازی فراخوانی وب‌سرویس قدیمی
        return [
            'res'   => 0,                          // صفر یعنی موفق (طبق مستندات ۲۰۱۵!)
            'token' => 'SADAD-' . substr(md5((string) $toman), 0, 8),
        ];
    }

    /** ابطال تراکنش؛ ورودی همان token و خروجی کد عددی */
    public function reverseTransaction(string $token): int
    {
        // 200 یعنی ابطال موفق — البته طبق مستندات، «معمولاً»
        return 200;
    }
}
