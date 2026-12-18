<?php

declare(strict_types=1);

/**
 * موجودیت سفارش — با دو نوع Lazy Load:
 *  - customer: Value Holder (نگه‌دارنده‌ی عمومی با لودر)
 *  - items: Lazy Initialization (چک null و لود با اولین دسترسی)
 * (نوع سوم — Virtual Proxy — در CustomerProxy برای سفارش ۳ استفاده شده است.)
 */
final class Order
{
    /** @var list<array{name: string, price: float}>|null اقلام (تا اولین دسترسی null می‌ماند) */
    private ?array $items = null;

    public function __construct(
        public readonly int $id,
        private readonly string $status,
        private readonly string $placedAt,
        private readonly ValueHolder|CustomerView $customer,
        private readonly Closure $itemLoader,
    ) {
    }

    /** مشتری فقط با اولین دسترسی از دیتابیس لود می‌شود (Value Holder یا Proxy) */
    public function customer(): CustomerView
    {
        return $this->customer instanceof ValueHolder
            ? $this->customer->get()
            : $this->customer;
    }

    /** اقلام — Lazy Initialization */
    public function items(): array
    {
        return $this->items ??= ($this->itemLoader)();
    }

    /** جمع سفارش (نیازمند اقلام → لود می‌کند) */
    public function total(): float
    {
        return array_sum(array_map(
            static fn (array $i): float => $i['price'],
            $this->items()
        ));
    }

    public function status(): string
    {
        return $this->status;
    }

    public function placedAt(): string
    {
        return $this->placedAt;
    }
}
