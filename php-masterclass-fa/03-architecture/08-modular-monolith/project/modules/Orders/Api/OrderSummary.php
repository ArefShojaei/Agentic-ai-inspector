<?php

declare(strict_types=1);

namespace Modular\Modules\Orders\Api;

/**
 * عکس لحظه‌ای سفارش برای مصرف‌کنندگان بیرونی.
 */
final class OrderSummary
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $customer,
        public readonly int $itemCount,
        public readonly int $total,
    ) {
    }
}
