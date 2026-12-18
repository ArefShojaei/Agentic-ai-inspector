<?php

declare(strict_types=1);

/**
 * مسئولیتِ تنها: هماهنگی مراحل پردازش سفارش (شبیه Service Layer).
 * خودش هیچ منطقی ندارد؛ فقط قطعه‌های تخصصی را کنار هم صدا می‌زند.
 */
final class OrderProcessor
{
    public function __construct(
        private readonly OrderValidator $validator,
        private readonly OrderRepository $repository,
        private readonly InvoiceGenerator $invoiceGenerator,
        private readonly Mailer $mailer,
        private readonly Logger $logger,
    ) {
    }

    public function process(Order $order): void
    {
        if (!$this->validator->validate($order)) {
            $this->logger->error('سفارش رد شد: ' . implode('؛ ', $this->validator->errors()));
            return;
        }

        $orderId = $this->repository->save($order);
        $invoice = $this->invoiceGenerator->generate($order, $orderId);

        $this->mailer->send($order->customerEmail(), "فاکتور سفارش #{$orderId}", $invoice);
        $this->logger->info("پردازش سفارش #{$orderId} با موفقیت تمام شد");
    }
}
