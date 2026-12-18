<?php

declare(strict_types=1);

namespace Shop\UseCases;

use Shop\Entities\Exception\BookNotFoundException;
use Shop\Entities\Order;
use Shop\UseCases\Port\BookRepository;
use Shop\UseCases\Port\In\PlaceOrderInputPort;
use Shop\UseCases\Port\NotificationService;
use Shop\UseCases\Port\PaymentGateway;

/**
 * UseCase «ثبت سفارش» — لایه‌ی Use Cases (سناریوهای کسب‌وکار).
 *
 * قاعده‌ی وابستگی در عمل: تمام use های این فایل از Shop\Entities
 * و Shop\UseCases هستند؛ یک واژه هم از Adapters یا وب یا دیتابیس نیست.
 * این کلاس درباره‌ی HTTP، HTML، SQL و فریم‌ورک هیچ نمی‌داند.
 */
final class PlaceOrderUseCase implements PlaceOrderInputPort
{
    private int $sequence = 0;

    public function __construct(
        private readonly BookRepository $books,          // پورت خروجی: مخزن کتاب
        private readonly PaymentGateway $payments,       // پورت خروجی: درگاه پرداخت
        private readonly NotificationService $notifier,  // پورت خروجی: اطلاع‌رسانی
    ) {
    }

    public function handle(PlaceOrderCommand $command): PlaceOrderResult
    {
        // ۱) ساخت سفارش با شناسه‌ی پیاپی (تولید شناسه هم قاعده‌ی دامنه است)
        $this->sequence++;
        $order = Order::place(
            sprintf('ORD-CLN-%03d', $this->sequence),
            $command->customer,
        );

        // ۲) اجرای قواعد دامنه: هر کتاب پیدا شود، موجودی‌اش رزرو شود
        foreach ($command->quantities as $bookId => $quantity) {
            $book = $this->books->find((int) $bookId)
                ?? throw new BookNotFoundException((int) $bookId);
            $order->add($book, $quantity);
            $this->books->save($book);
        }

        // ۳) پورت خروجی: درخواست پرداخت از درگاه
        $paid = $this->payments->charge(
            $order->orderId,
            $order->total(),
            $command->cardToken,
        );

        // ۴) نتیجه را به دامنه برگردان و از پورت اطلاع‌رسانی خبر بده
        if ($paid) {
            $order->markPaid();
            $this->notifier->orderPlaced($order->orderId, $order->customer, $order->total());
        } else {
            $order->markFailed();
            $this->notifier->paymentFailed($order->orderId, $order->customer);
        }

        // ۵) خروجی UseCase فقط DTO است؛ موجودیت‌ها از مرز بیرون نمی‌روند
        return new PlaceOrderResult(
            orderId: $order->orderId,
            customer: $order->customer,
            total: $order->total(),
            itemCount: $order->itemCount(),
            status: $order->status(),
        );
    }
}
