<?php

declare(strict_types=1);

namespace EventDriven\Domain;

/**
 * مخزن سفارش‌ها — درون‌حافظه‌ای برای دمو.
 */
final class OrderRepository
{
    /** @var array<string, Order> */
    private array $orders = [];

    public function save(Order $order): void
    {
        $this->orders[$order->orderId] = $order;
    }

    public function find(string $orderId): ?Order
    {
        return $this->orders[$orderId] ?? null;
    }

    public function count(): int
    {
        return count($this->orders);
    }
}
