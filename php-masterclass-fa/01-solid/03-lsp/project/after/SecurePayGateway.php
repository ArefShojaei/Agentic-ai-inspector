<?php

declare(strict_types=1);

namespace LspAfter;

require_once __DIR__ . '/RefundableGateway.php';

/** پرداخت امن: آنلاین و قابل استرداد */
final class SecurePayGateway implements RefundableGateway
{
    public function label(): string
    {
        return 'پرداخت امن';
    }

    public function pay(int $amountToman): TransactionResult
    {
        return new TransactionResult(
            gateway: $this->label(),
            status: TransactionStatus::Success,
            message: "پرداخت {$amountToman} تومانی از طریق درگاه انجام شد",
            transactionId: 'SP-' . random_int(100000, 999999),
        );
    }

    public function refund(string $transactionId, int $amountToman): TransactionResult
    {
        return new TransactionResult(
            gateway: $this->label(),
            status: TransactionStatus::Refunded,
            message: "مبلغ {$amountToman} تومان برای تراکنش {$transactionId} برگشت خورد",
        );
    }
}
