<?php

declare(strict_types=1);

/**
 * موجودیت سفارش: فقط داده و محاسباتِ خودِ سفارش.
 */
final class Order
{
    /** @var array<int, array{sku: string, title: string, price: float, qty: int}> */
    private array $items = [];

    public function __construct(
        private readonly string $orderNumber,
        private readonly string $customerEmail,
        private readonly PaymentMethod $paymentMethod,
    ) {
    }

    public function addItem(string $sku, string $title, float $price, int $qty): void
    {
        $this->items[] = ['sku' => $sku, 'title' => $title, 'price' => $price, 'qty' => $qty];
    }

    public function orderNumber(): string
    {
        return $this->orderNumber;
    }

    public function customerEmail(): string
    {
        return $this->customerEmail;
    }

    public function paymentMethod(): PaymentMethod
    {
        return $this->paymentMethod;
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
