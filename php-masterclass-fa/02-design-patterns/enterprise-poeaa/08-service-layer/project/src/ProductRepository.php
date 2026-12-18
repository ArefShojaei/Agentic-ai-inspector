<?php

declare(strict_types=1);

/** ریپازیتوری ساده‌ی محصولات روی دیتابیس درون‌حافظه */
final class ProductRepository
{
    public function __construct(
        private readonly InMemoryDatabase $db,
    ) {
    }

    public function findById(int $id): ?array
    {
        return $this->db->selectById('products', $id);
    }

    /** کاهش موجودی محصول (رزرو برای سفارش) */
    public function decrementStock(int $id, int $qty): void
    {
        $row = $this->db->selectById('products', $id) ?? throw new RuntimeException("محصول {$id} پیدا نشد.");
        $this->db->update('products', $id, ['stock' => (int) $row['stock'] - $qty]);
    }
}
