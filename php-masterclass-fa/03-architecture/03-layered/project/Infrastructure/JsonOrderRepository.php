<?php

declare(strict_types=1);

/**
 * زیرساخت: پیاده‌سازیِ فایلیِ قرارداد OrderRepository دامنه.
 * سفارش‌ها را در JSON append می‌کند — دامنه و کاربرد هیچ اطلاعی از
 * این جزئیات ندارند؛ فردا با MysqlOrderRepository عوض می‌شود و هیچ
 * لایه‌ای بالاتر از زیرساخت تغییر نمی‌کند.
 */
final class JsonOrderRepository implements OrderRepository
{
    public function __construct(
        private readonly string $filePath,
    ) {
    }

    public function save(Order $order): void
    {
        $records = $this->loadRecords();

        $records[] = [
            'order_number' => $order->orderNumber,
            'items' => array_map(
                static fn (array $item): array => [
                    'title' => $item['book']->title,
                    'qty' => $item['qty'],
                    'price' => $item['book']->price,
                ],
                $order->items,
            ),
            'total' => $order->total,
            'placed_at' => $order->placedAt,
        ];

        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        file_put_contents(
            $this->filePath,
            json_encode($records, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            LOCK_EX,
        );
    }

    public function count(): int
    {
        return count($this->loadRecords());
    }

    /** @return list<array<string, mixed>> */
    private function loadRecords(): array
    {
        if (!is_file($this->filePath)) {
            return [];
        }

        /** @var list<array<string, mixed>> */
        return json_decode((string) file_get_contents($this->filePath), true) ?? [];
    }
}
