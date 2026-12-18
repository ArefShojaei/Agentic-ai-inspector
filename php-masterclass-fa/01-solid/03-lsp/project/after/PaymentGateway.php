<?php

declare(strict_types=1);

namespace LspAfter;

/**
 * قراردادِ اصلی: فقط رفتاری که «همه‌ی» روش‌های پرداخت صادقانه تضمین می‌کنند.
 * استرداد از این قرارداد بیرون است تا روش‌های ناتوان مجبور به دروغ نشوند.
 */
interface PaymentGateway
{
    public function label(): string;

    public function pay(int $amountToman): TransactionResult;
}
