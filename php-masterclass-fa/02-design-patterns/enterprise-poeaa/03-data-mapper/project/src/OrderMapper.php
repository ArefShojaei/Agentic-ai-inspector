<?php

declare(strict_types=1);

/**
 * OrderMapper — لایه‌ی نگاشت کامل بین موجودیت Order و جدول‌های orders/order_items.
 * تمام دانش ذخیره‌سازی اینجاست؛ Order از وجود این کلاس هم بی‌خبر است.
 */
final class OrderMapper
{
    public function __construct(
        private readonly InMemoryDatabase $db,
    ) {
    }

    /** ذخیره: درج یا به‌روزرسانی + بازنویسی اقلام (دانش ذخیره‌سازی فقط همین‌جاست) */
    public function save(Order $order): void
    {
        if ($order->id() === null) {
            $this->insert($order);
        } else {
            $this->update($order);
        }
    }

    /** یافتن سفارش با شناسه و بازسازی موجودیت */
    public function find(int $id): ?Order
    {
        $row = $this->db->selectById('orders', $id);
        if ($row === null) {
            return null;
        }

        $order = Order::reconstitute((int) $row['id'], $row['customer'], $row['status']);
        $this->db->log("SELECT * FROM order_items WHERE order_id = {$id}");
        foreach ($this->db->select('order_items') as $item) {
            if ((int) $item['order_id'] === $id) {
                $order->addItem($item['name'], (int) $item['qty'], (float) $item['price']);
            }
        }

        return $order;
    }

    /** حذف سفارش و اقلام آن */
    public function delete(Order $order): void
    {
        if ($order->id() === null) {
            return; // هرگز ذخیره نشده؛ چیزی برای حذف نیست
        }
        foreach ($this->db->select('order_items') as $item) {
            if ((int) $item['order_id'] === $order->id()) {
                $this->db->delete('order_items', (int) $item['id']);
            }
        }
        $this->db->delete('orders', $order->id());
    }

    /** درج ردیف سفارش + اقلام آن */
    private function insert(Order $order): void
    {
        $id = $this->db->insert('orders', [
            'customer' => $order->customer(),
            'status'   => $order->status(),
        ]);

        foreach ($order->items() as $item) {
            $this->db->insert('order_items', [
                'order_id' => $id,
                'name'     => $item['name'],
                'qty'      => $item['qty'],
                'price'    => $item['price'],
            ]);
        }
        // شیء دامنه همچنان به همه‌ی قوانین‌اش وفادار است؛ فقط شناسه‌ی رکورد را می‌گیرد
        $order->assignId($id);
    }

    /** به‌روزرسانی وضعیت/مشتری و بازنویسی اقلام */
    private function update(Order $order): void
    {
        $this->db->update('orders', $order->id(), [
            'customer' => $order->customer(),
            'status'   => $order->status(),
        ]);

        // راه ساده: اقلام قبلی حذف و دوباره درج می‌شوند
        foreach ($this->db->select('order_items') as $item) {
            if ((int) $item['order_id'] === $order->id()) {
                $this->db->delete('order_items', (int) $item['id']);
            }
        }
        foreach ($order->items() as $item) {
            $this->db->insert('order_items', [
                'order_id' => $order->id(),
                'name'     => $item['name'],
                'qty'      => $item['qty'],
                'price'    => $item['price'],
            ]);
        }
    }
}
