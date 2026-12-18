<?php

declare(strict_types=1);

/**
 * سرویس ثبت سفارش: تنها مسئولیتش «هماهنگی جریان ثبت سفارش» است.
 * هیچ منطق اعتبارسنجی/ذخیره/فاکتور/ایمیل داخلش نیست — همه تزریق شده‌اند.
 */
final class OrderService
{
    public function __construct(
        private readonly OrderValidator $validator,
        private readonly OrderRepository $repository,
        private readonly InvoiceGenerator $invoiceGenerator,
        private readonly Mailer $mailer,
        private readonly Logger $logger,
    ) {
    }

    /**
     * ثبت سفارش: اعتبارسنجی ← ذخیره ← فاکتور ← ایمیل ← لاگ.
     * در صورت موفقیت شناسه‌ی سفارش، در غیر این صورت null برمی‌گرداند.
     */
    public function place(Order $order): ?int
    {
        echo "[OrderService] ثبت سفارش {$order->orderNumber()} آغاز شد — روش: {$order->paymentMethod()->label()}" . PHP_EOL;

        if (!$this->validator->validate($order)) {
            $this->logger->error('سفارش رد شد: ' . implode('؛ ', $this->validator->errors()));
            return null;
        }

        $orderId = $this->repository->save($order);
        $invoice = $this->invoiceGenerator->generate($order, $orderId);

        if (!$this->mailer->send($order->customerEmail(), "فاکتور سفارش {$order->orderNumber()}", $invoice)) {
            $this->logger->error("ارسال ایمیل سفارش #{$orderId} ناموفق بود؛ سفارش ذخیره شد اما مشتری بی‌خبر است");
            return $orderId;
        }

        $this->logger->info("سفارش #{$orderId} با موفقیت ثبت و فاکتور صادر شد");

        return $orderId;
    }
}
