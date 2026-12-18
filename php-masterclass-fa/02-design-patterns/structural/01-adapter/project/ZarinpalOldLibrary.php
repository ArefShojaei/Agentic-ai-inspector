<?php

declare(strict_types=1);

/**
 * سازگارشده‌ی ۲ (Adaptee): کتابخانه‌ی «زرین‌پال قدیمی» — سبک دیگری از ناسازگاری:
 * مبالغ ریالی ولی متدهای جدا برای request/verify و خروجیِ آبجکت-مانند با پرچم بولی.
 */
final class ZarinpalOldLibrary
{
    /** درخواست پرداخت؛ خروجی: شناسه یا false */
    public function requestPayment(int $amountRial, string $email): string|false
    {
        if ($amountRial < 10_000) {
            return false; // حداقل مبلغ در این درگاه ۱۰,۰۰۰ ریال است
        }

        return 'ZP-' . substr(sha1($email . $amountRial), 0, 10);
    }

    /** تایید و در نهایت بازگشت وجه؛ خروجی بولی + مقدار برگشتی با ارجاع */
    public function refundWithAuthority(string $authority, ?int &$refundedRial = null): bool
    {
        $refundedRial = random_int(1, 99) * 1_000; // شبیه‌سازی
        $authority = trim($authority);

        return $authority !== '';
    }
}
