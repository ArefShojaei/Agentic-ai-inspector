<?php

declare(strict_types=1);

namespace LspBefore;

require_once __DIR__ . '/PaymentMethod.php';

/** درگاه زرین‌پال: پرداخت و استرداد آنلاین — فرزند خوش‌رفتار */
final class ZarinPalGateway extends PaymentMethod
{
    public function __construct()
    {
        parent::__construct('زرین‌پال');
    }

    public function pay(int $amountToman): TransactionResult
    {
        return new TransactionResult(
            gateway: $this->label,
            status: TransactionStatus::Success,
            message: "پرداخت {$amountToman} تومانی آنلاین انجام شد",
            transactionId: 'ZP-' . random_int(100000, 999999),
        );
    }

    public function refund(string $transactionId, int $amountToman): TransactionResult
    {
        return new TransactionResult(
            gateway: $this->label,
            status: TransactionStatus::Refunded,
            message: "مبلغ {$amountToman} تومان برای تراکنش {$transactionId} برگشت خورد",
        );
    }
}
