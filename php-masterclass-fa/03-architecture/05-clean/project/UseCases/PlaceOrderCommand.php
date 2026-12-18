<?php

declare(strict_types=1);

namespace Shop\UseCases;

/**
 * فرمان ورودی (Input DTO) — داده‌ی خامِ درخواست، ترجمه‌شده به زبان دامنه.
 *
 * @param array<int, int> $quantities  نگاشت «شناسه کتاب => تعداد»
 */
final class PlaceOrderCommand
{
    /**
     * @param array<int, int> $quantities
     */
    public function __construct(
        public readonly string $customer,
        public readonly array $quantities,
        public readonly string $cardToken,
    ) {
    }
}
