<?php

declare(strict_types=1);

/** پیاده‌سازی شبیه‌سازی‌شده‌ی درگاه پرداخت */
final class FakePaymentGateway implements PaymentGateway
{
    public function charge(string $customer, float $amount): string
    {
        if ($amount > 10_000_000.0) { // قانون شبیه‌سازی: مبالغ خیلی بزرگ رد می‌شوند
            throw new DomainException('پرداخت از سمت بانک رد شد (سقف مجاز)');
        }

        return 'TRX-' . substr(md5($customer . $amount), 0, 8);
    }
}
