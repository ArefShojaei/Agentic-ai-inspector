<?php

declare(strict_types=1);

namespace LspAfter;

require_once __DIR__ . '/PaymentGateway.php';
require_once __DIR__ . '/RefundableGateway.php';

/**
 * سرویس پرداختِ «صادق»: هر عملیات فقط با قراردادِ مربوط به خودش کار می‌کند.
 * pay با هر PaymentGateway، refund فقط با RefundableGateway.
 */
final class CheckoutService
{
    public function pay(PaymentGateway $gateway, int $amountToman): TransactionResult
    {
        return $gateway->pay($amountToman);
    }

    /** استردادِ تک‌درگاهی — فقط با قراردادِ قابل‌استرداد؛ خطای نوع همین مرز نگهبان است */
    public function refund(RefundableGateway $gateway, string $transactionId, int $amountToman): TransactionResult
    {
        return $gateway->refund($transactionId, $amountToman);
    }

    /** @param array<int, RefundableGateway> $gateways */
    public function batchRefund(array $gateways, int $amountToman): void
    {
        foreach ($gateways as $gateway) {
            $result = $gateway->refund('TX-' . random_int(1000, 9999), $amountToman);
            echo '  ' . $result->line() . PHP_EOL;
        }
    }
}
