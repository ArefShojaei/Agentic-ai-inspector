<?php

declare(strict_types=1);

namespace LspBefore;

/**
 * قراردادِ «هر روش پرداخت» — با فرضِ اشتباه:
 * «هر روشی که پول می‌گیرد، می‌تواند پس بدهد هم.»
 * همین فرض، جایی که LSP را می‌شکند.
 */
abstract class PaymentMethod
{
    public function __construct(protected readonly string $label)
    {
    }

    public function label(): string
    {
        return $this->label;
    }

    abstract public function pay(int $amountToman): TransactionResult;

    // این متدِ انتزاعی، فرزندانِ ناتوان را به دروغ وامی‌دارد
    abstract public function refund(string $transactionId, int $amountToman): TransactionResult;
}
