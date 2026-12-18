<?php

declare(strict_types=1);

/**
 * مسئولیت تنها: نگهداری سفارش‌ها (اینجا در حافظه؛ در پروژه‌ی واقعی MySQL).
 */
final class OrderRepository
{
    private int $nextId = 1000;

    /** @var array<int, array{number: string, customer: string, payment: string, total: float}> */
    private array $orders = [];

    public function save(Order $order): int
    {
        $id = ++$this->nextId;
        $this->orders[$id] = [
            'number' => $order->orderNumber(),
            'customer' => $order->customerEmail(),
            'payment' => $order->paymentMethod()->label(),
            'total' => $order->total(),
        ];
        echo "  [Repository] سفارش #{$id} ({$order->orderNumber()}) ذخیره شد" . PHP_EOL;

        return $id;
    }

    /** @return array<int, array{number: string, customer: string, payment: string, total: float}> */
    public function all(): array
    {
        return $this->orders;
    }
}
