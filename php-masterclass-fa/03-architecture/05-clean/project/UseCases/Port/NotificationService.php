<?php

declare(strict_types=1);

namespace Shop\UseCases\Port;

/**
 * پورت خروجی (Output Port) — قرارداد اطلاع‌رسانی.
 * فردا «ایمیل + SMS + push» یعنی فقط یک آداپتور تازه؛ نه تغییرِ UseCase.
 */
interface NotificationService
{
    public function orderPlaced(string $orderId, string $customer, int $total): void;

    public function paymentFailed(string $orderId, string $customer): void;
}
