<?php

declare(strict_types=1);

namespace LspAfter;

require_once __DIR__ . '/RefundableGateway.php';

/** زرین‌پال: آنلاین و قابل استرداد */
final class ZarinPalGateway implements RefundableGateway
{
    public function label(): string
    {
        return 'زرین‌پال';
    }

    public function pay(int $amountToman): TransactionResult
    {
        return new TransactionResult(
            gateway: $this->label(),
            status: TransactionStatus::Success,
            message: "پرداخت {$amountToman} تومانی آنلاین انجام شد",
            transactionId: 'ZP-' . random_int(100000, 999999),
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
