<?php

declare(strict_types=1);

namespace Modular\Modules\Orders;

use Modular\Modules\Catalog\Api\CatalogApi;
use Modular\Modules\Orders\Api\OrderPlaced;
use Modular\Shared\ModuleRegistry;

/**
 * سرویس داخلی ثبت سفارش.
 * نکته‌ی کلیدی: قرارداد کاتالوگ را «موقع فراخوانی» می‌گیرد نه موقع ساخت؛
 * چون Registry باید بتواند بگوید صاحبِ قرارداد الان روشن است یا خاموش.
 */
final class PlaceOrderService
{
    private int $sequence = 0;

    public function __construct(
        private readonly ModuleRegistry $registry,
        private readonly OrderRepository $orders,
    ) {
    }

    /** @param array<int, int> $quantities */
    public function place(string $customer, array $quantities): string
    {
        if (trim($customer) === '') {
            throw new \InvalidArgumentException('نام مشتری نمی‌تواند خالی باشد.');
        }
        if ($quantities === []) {
            throw new \InvalidArgumentException('سبد خرید خالی است.');
        }

        // تنها مسیرِ مجازِ رسیدن به داده‌ی کاتالوگ: قرارداد عمومی‌اش
        $catalog = $this->registry->contract(CatalogApi::class);

        $lines = [];
        $total = 0;
        foreach ($quantities as $bookId => $qty) {
            $book = $catalog->bookById((int) $bookId)
                ?? throw new \InvalidArgumentException("کتاب شماره {$bookId} در کاتالوگ نیست.");
            $lines[] = ['bookId' => $book->id, 'title' => $book->title, 'qty' => $qty, 'price' => $book->price];
            $total += $book->price * $qty;
        }

        $this->sequence++;
        $order = new Order(
            orderId: sprintf('ORD-MOD-%03d', $this->sequence),
            customer: $customer,
            lines: $lines,
            total: $total,
        );
        $this->orders->save($order);

        // اطلاع‌رسانی به هر ماژولی که گوش می‌دهد — ما نمی‌دانیم چه کسی
        $this->registry->publish('orders.order_placed', new OrderPlaced(
            orderId: $order->orderId,
            customer: $order->customer,
            lines: $order->lines,
            total: $order->total,
            occurredOn: date('Y-m-d H:i:s'),
        ));

        return $order->orderId;
    }
}
