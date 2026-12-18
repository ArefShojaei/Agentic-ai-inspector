<?php

declare(strict_types=1);

/**
 * Mapper سفارش‌ها — لیست سفارش‌ها را «سبک» برمی‌گرداند:
 * مشتری و اقلام، لودر lazy دارند و تا مصرف نشوند کوئری نمی‌خورند.
 */
final class OrderMapper
{
    public function __construct(
        private readonly InMemoryDatabase $db,
        private readonly CustomerMapper $customers,
    ) {
    }

    /** @return Order[] */
    public function findAll(): array
    {
        $rows = $this->db->select('orders'); // یک کوئری برای خودِ سفارش‌ها

        return array_map(
            function (array $row): Order {
                $orderId = (int) $row['id'];
                $customerId = (int) $row['customer_id'];

                return new Order(
                    $orderId,
                    $row['status'],
                    $row['placed_at'],
                    // مشتری سفارش‌های ۱ و ۲: Value Holder
                    // سفارش ۳: Virtual Proxy (برای نمایش نوع سوم)
                    $orderId === 3
                        ? new CustomerProxy($customerId, $this->customers)
                        : new ValueHolder(fn (): CustomerView => $this->customers->findById($customerId) ?? throw new RuntimeException('مشتری پیدا نشد')),
                    // اقلام: Lazy Initialization از طریق لودر
                    fn (): array => $this->loadItems($orderId),
                );
            },
            $rows
        );
    }

    /** خواندن اقلام یک سفارش از جدول order_items */
    private function loadItems(int $orderId): array
    {
        $this->db->log("SELECT * FROM order_items WHERE order_id = {$orderId}");
        $items = [];
        foreach ($this->db->select('order_items') as $row) {
            if ((int) $row['order_id'] === $orderId) {
                $items[] = ['name' => $row['name'], 'price' => (float) $row['price']];
            }
        }

        return $items;
    }
}
