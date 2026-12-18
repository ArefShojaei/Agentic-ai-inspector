<?php

declare(strict_types=1);

/**
 * قرارداد نگهداری سفارش‌ها — تعریف در دامنه، پیاده‌سازی در زیرساخت.
 */
interface OrderRepository
{
    public function save(Order $order): void;

    public function count(): int;
}
