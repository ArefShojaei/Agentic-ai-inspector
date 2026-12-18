<?php

declare(strict_types=1);

/** رویداد «سفارش ثبت شد» — فقط یک کیف داده‌ی تغییرناپذیر است */
final class OrderPlaced
{
    public function __construct(
        public readonly int $orderId,
        public readonly string $customer,
        public readonly int $amount,
        /** @var string[] نام محصولات */
        public readonly array $items,
    ) {
    }

    public function itemsLabel(): string
    {
        return implode('، ', $this->items);
    }
}
