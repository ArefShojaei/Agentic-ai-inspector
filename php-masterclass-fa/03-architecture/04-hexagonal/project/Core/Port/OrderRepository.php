<?php

declare(strict_types=1);

/**
 * پورت ثانویه (خروجی) — قرارداد نگهداری سفارش‌ها روی مرز هسته.
 */
interface OrderRepository
{
    public function save(Order $order): void;

    public function count(): int;
}
