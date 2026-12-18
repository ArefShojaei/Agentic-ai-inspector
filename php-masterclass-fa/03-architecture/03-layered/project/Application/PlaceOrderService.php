<?php

declare(strict_types=1);

/**
 * کاربرد: نهایی‌کردن سفارش.
 * از بیرون فقط «سبد» می‌گیرد و «سفارش» می‌دهد؛ نحوه‌ی ذخیره را
 * OrderRepository (زیرساخت) تعیین می‌کند.
 */
final class PlaceOrderService
{
    public function __construct(
        private readonly OrderRepository $orders,
    ) {
    }

    public function execute(Cart $cart): Order
    {
        if ($cart->isEmpty()) {
            throw new DomainException('سبد خرید خالی است؛ سفارشی برای ثبت نیست.');
        }

        $order = Order::fromCart($cart, $this->orders->count() + 1);
        $this->orders->save($order);
        $cart->clear();

        return $order;
    }
}
