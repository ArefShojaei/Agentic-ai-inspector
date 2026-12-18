<?php

declare(strict_types=1);

namespace Modular\Modules\Orders;

use Modular\Modules\Orders\Api\OrderSummary;
use Modular\Modules\Orders\Api\OrdersApi;

/**
 * پیاده‌سازی داخلی قرارداد OrdersApi.
 */
final class OrdersService implements OrdersApi
{
    public function __construct(
        private readonly PlaceOrderService $placeOrder,
        private readonly OrderRepository $orders,
    ) {
    }

    public function placeOrder(string $customer, array $quantities): string
    {
        return $this->placeOrder->place($customer, $quantities);
    }

    public function listOrders(): array
    {
        return array_map(
            static fn (Order $order): OrderSummary => new OrderSummary(
                $order->orderId,
                $order->customer,
                $order->itemCount(),
                $order->total,
            ),
            $this->orders->all(),
        );
    }
}
