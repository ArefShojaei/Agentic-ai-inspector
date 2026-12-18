<?php

declare(strict_types=1);

require_once __DIR__ . '/PaymentGateway.php';
require_once __DIR__ . '/PaymentResult.php';
require_once __DIR__ . '/ZarinpalOldLibrary.php';

/**
 * هم‌سازِ زرین‌پال قدیمی: خروجی false را به PaymentResult ناموفق ترجمه می‌کند
 * و پارامتر by-ref کتابخانه را برای مشتری نامرئی می‌سازد.
 */
final class ZarinpalAdapter implements PaymentGateway
{
    public function __construct(private readonly ZarinpalOldLibrary $library)
    {
    }

    public function charge(int $amountRial, string $description): PaymentResult
    {
        $authority = $this->library->requestPayment($amountRial, 'billing@shop.ir');

        // کتابخانه قدیمی به جای خطا false برمی‌گرداند؛ ما آن را به پیام روشن تبدیل می‌کنیم
        if ($authority === false) {
            return new PaymentResult(false, '', 'مبلغ از حداقلِ درگاه زرین‌پال کمتر است (۱۰,۰۰۰ ریال)');
        }

        return new PaymentResult(true, $authority, 'پرداخت از طریق زرین‌پال انجام شد');
    }

    public function refund(string $referenceId): PaymentResult
    {
        $refundedRial = 0;
        $ok = $this->library->refundWithAuthority($referenceId, $refundedRial);

        if (!$ok) {
            return new PaymentResult(false, $referenceId, 'بازگشت وجه زرین‌پال ناموفق بود');
        }

        return new PaymentResult(
            true,
            $referenceId,
            sprintf('بازگشت %s ریال ثبت شد', number_format($refundedRial)),
        );
    }

    public function name(): string
    {
        return 'زرین‌پال (قدیمی)';
    }
}
