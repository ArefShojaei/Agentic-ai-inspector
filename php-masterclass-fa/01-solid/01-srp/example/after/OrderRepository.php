<?php

declare(strict_types=1);

/**
 * مسئولیتِ تنها: ذخیره و بازیابی سفارش (اینجا: حافظه به‌جای دیتابیس).
 * تعویض MySQL با MongoDB → فقط این کلاس عوض می‌شود.
 */
final class OrderRepository
{
    private int $nextId = 1000;

    /** @var array<int, array{customer: string, total: float}> */
    private array $storage = [];

    public function save(Order $order): int
    {
        $id = ++$this->nextId;
        $this->storage[$id] = ['customer' => $order->customerEmail(), 'total' => $order->total()];
        echo "  [Repository] سفارش #{$id} ذخیره شد ({$order->customerEmail()})" . PHP_EOL;

        return $id;
    }

    /** @return array<int, array{customer: string, total: float}> */
    public function all(): array
    {
        return $this->storage;
    }
}
