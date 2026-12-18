<?php

declare(strict_types=1);

namespace LspBefore;

/** وضعیت تراکنش */
enum TransactionStatus: string
{
    case Success = 'success';
    case Failed = 'failed';
    case Refunded = 'refunded';
}

/** شیء ارزشِ نتیجه‌ی تراکنش */
final class TransactionResult
{
    public function __construct(
        public readonly string $gateway,
        public readonly TransactionStatus $status,
        public readonly string $message,
        public readonly ?string $transactionId = null,
    ) {
    }

    public function line(): string
    {
        return sprintf('[%s] %s — %s', $this->gateway, $this->status->value, $this->message);
    }
}
