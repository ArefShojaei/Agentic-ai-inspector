<?php

declare(strict_types=1);

namespace Modular\Modules\Orders;

/**
 * مخزن داخلی سفارش‌ها — دیتابیس خصوصی ماژول Orders.
 */
final class OrderRepository
{
    /** @var array<string, Order> */
    private array $orders = [];

    public function save(Order $order): void
    {
        $this->orders[$order->orderId] = $order;
    }

    /** @return list<Order> */
    public function all(): array
    {
        return array_values($this->orders);
    }

    public function count(): int
    {
        return count($this->orders);
    }
}
