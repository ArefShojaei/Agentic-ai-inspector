<?php

declare(strict_types=1);

namespace Modular\Modules\Orders\Api;

/**
 * قرارداد عمومی ماژول Orders — درگاه رسمی ثبت و فهرست‌کردن سفارش‌ها.
 */
interface OrdersApi
{
    /**
     * @param array<int, int> $quantities شناسه کتاب => تعداد
     * @return string شناسه‌ی سفارش
     */
    public function placeOrder(string $customer, array $quantities): string;

    /** @return list<OrderSummary> */
    public function listOrders(): array;
}
