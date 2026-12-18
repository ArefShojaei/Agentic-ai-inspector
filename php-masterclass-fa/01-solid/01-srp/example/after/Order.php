<?php

declare(strict_types=1);

/**
 * کلاس Order بعد از تفکیک: فقط «حامل داده‌ی سفارش» است.
 * نه اعتبارسنجی می‌کند، نه ذخیره می‌کند، نه ایمیل می‌زند.
 */
final class Order
{
    /** @var array<int, array{sku: string, title: string, price: float, qty: int}> */
    private array $items = [];

    public function __construct(private readonly string $customerEmail)
    {
    }

    public function addItem(string $sku, string $title, float $price, int $qty): void
    {
        $this->items[] = ['sku' => $sku, 'title' => $title, 'price' => $price, 'qty' => $qty];
    }

    public function customerEmail(): string
    {
        return $this->customerEmail;
    }

    /** @return array<int, array{sku: string, title: string, price: float, qty: int}> */
    public function items(): array
    {
        return $this->items;
    }

    public function total(): float
    {
        return array_sum(array_map(
            static fn (array $item): float => $item['price'] * $item['qty'],
            $this->items,
        ));
    }
}
