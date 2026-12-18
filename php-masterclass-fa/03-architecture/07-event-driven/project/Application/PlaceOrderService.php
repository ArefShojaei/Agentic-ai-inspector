<?php

declare(strict_types=1);

namespace EventDriven\Application;

use EventDriven\Domain\Catalog;
use EventDriven\Domain\Order;
use EventDriven\Domain\OrderRepository;
use EventDriven\Shared\EventBus;

/**
 * سرویس «ثبت سفارش» — ناشر (Publisher).
 * دامنه نمی‌داند کسی گوش می‌دهد؛ این سرویس رویدادهای ضبط‌شده را روی باس منتشر می‌کند.
 */
final class PlaceOrderService
{
    private int $sequence = 0;

    public function __construct(
        private readonly Catalog $catalog,
        private readonly OrderRepository $orders,
        private readonly EventBus $bus,
        private readonly string $idPrefix = 'ORD-EVT',
    ) {
    }

    /** @param array<int, int> $quantities شناسه کتاب => تعداد */
    public function place(string $customer, array $quantities): string
    {
        if (trim($customer) === '') {
            throw new \InvalidArgumentException('نام مشتری نمی‌تواند خالی باشد.');
        }
        if ($quantities === []) {
            throw new \InvalidArgumentException('سبد خرید خالی است.');
        }

        $lines = [];
        $total = 0;
        foreach ($quantities as $bookId => $qty) {
            $book = $this->catalog->find((int) $bookId)
                ?? throw new \InvalidArgumentException("کتاب شماره {$bookId} در کاتالوگ نیست.");
            $lines[] = ['bookId' => $book->id, 'title' => $book->title, 'qty' => $qty, 'price' => $book->price];
            $total += $book->price * $qty;
        }

        $this->sequence++;
        $order = Order::place(
            orderId: sprintf('%s-%03d', $this->idPrefix, $this->sequence),
            customer: $customer,
            lines: $lines,
            total: $total,
        );
        $this->orders->save($order);

        // انتشار واقعیت به هر کسی که گوش می‌دهد (ایمیل، انبار، آمار، جستجو...)
        foreach ($order->releaseEvents() as $event) {
            $this->bus->publish($event);
        }

        return $order->orderId;
    }
}
