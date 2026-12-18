<?php

declare(strict_types=1);

namespace LspBefore;

require_once __DIR__ . '/PaymentMethod.php';

/**
 * درگاه نقدی (پرداخت در محل): پول را هنگام تحویل می‌گیرد،
 * اما برایِ رضایت کامپایلر باید refund را «به‌زور» پیاده کند و می‌شکند.
 * نقطه‌ی نقض LSP همین‌جاست.
 */
final class CashOnDeliveryGateway extends PaymentMethod
{
    public function __construct()
    {
        parent::__construct('درگاه نقدی (COD)');
    }

    public function pay(int $amountToman): TransactionResult
    {
        return new TransactionResult(
            gateway: $this->label,
            status: TransactionStatus::Success,
            message: "مبلغ {$amountToman} تومان هنگام تحویل نقدی دریافت می‌شود",
            transactionId: 'COD-' . random_int(100000, 999999),
        );
    }

    public function refund(string $transactionId, int $amountToman): TransactionResult
    {
        // فرزند، انتظارِ ایجادشده توسط والد را نقض می‌کند
        throw new \BadMethodCallException(
            "درگاه نقدی قابل استرداد نیست؛ مبلغ {$amountToman} تومان باید حضوری/کارت‌به‌کارت برگردد",
        );
    }
}
