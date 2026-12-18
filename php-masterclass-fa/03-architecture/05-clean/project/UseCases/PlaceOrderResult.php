<?php

declare(strict_types=1);

namespace Shop\UseCases;

use Shop\Entities\OrderStatus;

/**
 * خروجی UseCase (Output DTO) — تنها چیزی که از مرز UseCase بیرون می‌رود.
 * آداپتور وب از روی همین DTO پاسخ HTTP را می‌سازد؛ نه از روی موجودیت‌ها.
 */
final class PlaceOrderResult
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $customer,
        public readonly int $total,
        public readonly int $itemCount,
        public readonly OrderStatus $status,
    ) {
    }

    public function succeeded(): bool
    {
        return $this->status === OrderStatus::Paid;
    }

    public function formattedTotal(): string
    {
        return number_format($this->total) . ' تومان';
    }
}
