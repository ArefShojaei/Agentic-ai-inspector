<?php

declare(strict_types=1);

/**
 * لایه‌ی سرویس — مرز برنامه و هماهنگ‌کننده‌ی use-case «ثبت سفارش».
 * همه‌ی قدم‌های یک تراکنش کسب‌وکار اینجاست؛ Controller فقط صدا می‌زند.
 */
final class OrderService
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly PaymentGateway $payments,
        private readonly InMemoryDatabase $db, // نقش OrderRepository برای کوتاه‌ماندن دمو
        private readonly EventBus $events,
    ) {
    }

    /** use-case: ثبت سفارش — اعتبارسنجی، موجودی، پرداخت، ثبت و رویداد */
    public function placeOrder(string $customer, int $productId, int $qty): int
    {
        // ۱) اعتبارسنجی ورودی
        if ($qty <= 0) {
            throw new InvalidArgumentException('تعداد باید حداقل ۱ باشد.');
        }

        // ۲) بررسی موجودی
        $product = $this->products->findById($productId)
            ?? throw new DomainException("محصول {$productId} وجود ندارد.");
        if ((int) $product['stock'] < $qty) {
            throw new DomainException("موجودی «{$product['name']}» کافی نیست (موجودی: {$product['stock']}).");
        }

        // ۳) پرداخت (درگاه خارجی)
        $total = $qty * (float) $product['price'];
        $trxId = $this->payments->charge($customer, $total);

        // ۴) ثبت سفارش و کاهش موجودی
        $orderId = $this->db->insert('orders', [
            'customer'   => $customer,
            'product_id' => $productId,
            'qty'        => $qty,
            'total'      => $total,
            'trx'        => $trxId,
            'status'     => 'paid',
        ]);
        $this->products->decrementStock($productId, $qty);

        // ۵) انتشار رویداد برای بقیه‌ی سیستم (ایمیل، گزارش، ...)
        $this->events->dispatch('order.placed', new OrderPlaced($orderId, $customer, $total));

        return $orderId;
    }
}
