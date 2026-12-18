<?php

declare(strict_types=1);

namespace Shop\Adapters\Out\Payment;

use Shop\UseCases\Port\PaymentGateway;

/**
 * آداپتور خروجی: درگاه پرداختِ شبیه‌سازی‌شده.
 * قانون دمو: کارتی که به «0000» ختم شود همیشه رد می‌شود.
 * در دنیای واقعی این‌جا اتصال به درگاه بانکی، امضای درخواست و لاگ تراکنش است.
 */
final class SimulatedPaymentGateway implements PaymentGateway
{
    public function charge(string $orderId, int $amount, string $cardToken): bool
    {
        return str_ends_with($cardToken, '0000') === false;
    }
}
