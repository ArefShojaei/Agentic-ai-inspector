<?php

declare(strict_types=1);

namespace LspAfter;

require_once __DIR__ . '/PaymentGateway.php';

/**
 * درگاه نقدی (COD): فقط قراردادِ پایه را پیاده می‌کند.
 * دیگر نه دروغ می‌گوید نه می‌شکند — RefundableGateway اصلاً ادعایش را ندارد.
 */
final class CashOnDeliveryGateway implements PaymentGateway
{
    public function label(): string
    {
        return 'درگاه نقدی (COD)';
    }

    public function pay(int $amountToman): TransactionResult
    {
        return new TransactionResult(
            gateway: $this->label(),
            status: TransactionStatus::Success,
            message: "مبلغ {$amountToman} تومان هنگام تحویل نقدی دریافت می‌شود",
            transactionId: 'COD-' . random_int(100000, 999999),
        );
    }
}
