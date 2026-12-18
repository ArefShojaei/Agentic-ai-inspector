<?php

declare(strict_types=1);

namespace Shop\UseCases\Port;

/**
 * پورت خروجی (Output Port) — قرارداد درگاه پرداخت.
 * UseCase درباره‌ی «چطور» پرداخت انجام می‌شود هیچ فرضی ندارد؛
 * فقط می‌پرسد: تراکنش قبول شد یا نه؟
 */
interface PaymentGateway
{
    public function charge(string $orderId, int $amount, string $cardToken): bool;
}
