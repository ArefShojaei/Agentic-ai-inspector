<?php

declare(strict_types=1);

namespace LspBefore;

require_once __DIR__ . '/PaymentMethod.php';

/**
 * سرویس پرداختِ «بی‌دفاع» — فقط با والد (PaymentMethod) کار می‌کند
 * و مطمئن است refund برای همه امن است. نیست!
 */
final class CheckoutService
{
    /**
     * استرداد گروهی: اگر یکی از روش‌ها throw کند، کل حلقه می‌میرد
     * و تراکنش‌های بعدی هرگز پردازش نمی‌شوند.
     *
     * @param array<int, PaymentMethod> $gateways
     */
    public function batchRefund(array $gateways, int $amountToman): void
    {
        foreach ($gateways as $gateway) {
            $result = $gateway->refund('TX-' . random_int(1000, 9999), $amountToman);
            echo '  ' . $result->line() . PHP_EOL;
        }
    }
}
