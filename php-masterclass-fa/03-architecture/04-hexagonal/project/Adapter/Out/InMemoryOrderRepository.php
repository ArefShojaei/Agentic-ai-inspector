<?php

declare(strict_types=1);

/**
 * آداپتور ثانویه: نگهداری سفارش‌ها در حافظه (برای تست و دمو).
 */
final class InMemoryOrderRepository implements OrderRepository
{
    /** @var list<Order> */
    private array $orders = [];

    public function save(Order $order): void
    {
        $this->orders[] = $order;
    }

    public function count(): int
    {
        return count($this->orders);
    }
}
