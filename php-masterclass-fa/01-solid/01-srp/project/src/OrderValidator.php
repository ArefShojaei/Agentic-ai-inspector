<?php

declare(strict_types=1);

/**
 * مسئولیت تنها: قواعد اعتبارسنجی سفارش فروشگاه.
 */
final class OrderValidator
{
    /** @var array<int, string> */
    private array $errors = [];

    public function validate(Order $order): bool
    {
        $this->errors = [];

        if (!filter_var($order->customerEmail(), FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = "ایمیل مشتری نامعتبر است ({$order->orderNumber()})";
        }

        if ($order->items() === []) {
            $this->errors[] = "سفارش {$order->orderNumber()} آیتمی ندارد";
        }

        foreach ($order->items() as $item) {
            if ($item['price'] <= 0 || $item['qty'] <= 0) {
                $this->errors[] = "قیمت یا تعداد آیتم «{$item['title']}» نامعتبر است";
            }
        }

        return $this->errors === [];
    }

    /** @return array<int, string> */
    public function errors(): array
    {
        return $this->errors;
    }
}
