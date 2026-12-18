<?php

declare(strict_types=1);

/**
 * نتیجه‌ی یک عملیات پرداخت — شیء ارزشی تغییرناپذیر
 */
final class PaymentResult
{
    public function __construct(
        public readonly bool $success,
        public readonly string $referenceId,
        public readonly string $message,
    ) {
    }

    public function __toString(): string
    {
        $status = $this->success ? 'موفق' : 'ناموفق';

        return sprintf('[%s] %s — پیگیری: %s', $status, $this->message, $this->referenceId);
    }
}
