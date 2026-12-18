<?php

declare(strict_types=1);

namespace Cqrs\WriteSide;

/**
 * فرمان نوشتن: «سفارش ثبت کن» — فقط قصد را بیان می‌کند، نه نتیجه را.
 *
 * @param array<int, int> $quantities  شناسه کتاب => تعداد
 */
final class PlaceOrderCommand
{
    /**
     * @param array<int, int> $quantities
     */
    public function __construct(
        public readonly string $customer,
        public readonly array $quantities,
    ) {
    }
}
