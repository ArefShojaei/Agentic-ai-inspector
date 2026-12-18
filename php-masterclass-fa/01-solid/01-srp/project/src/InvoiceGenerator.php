<?php

declare(strict_types=1);

/**
 * مسئولیت تنها: تولید فاکتور (شماره‌گذاری + متن رسمی).
 */
final class InvoiceGenerator
{
    public function __construct(private readonly string $shopName = 'فروشگاه دِوِلوبِر شاپ')
    {
    }

    public function generate(Order $order, int $orderId): string
    {
        $lines = [
            "فاکتور #F-{$orderId} — {$this->shopName}",
            'سفارش: ' . $order->orderNumber() . ' | مشتری: ' . $order->customerEmail(),
            'روش پرداخت: ' . $order->paymentMethod()->label(),
            str_repeat('=', 42),
        ];

        foreach ($order->items() as $item) {
            $lines[] = sprintf(
                '%s × %d = %s تومان',
                $item['title'],
                $item['qty'],
                number_format($item['price'] * $item['qty']),
            );
        }

        $lines[] = str_repeat('=', 42);
        $lines[] = 'مبلغ کل: ' . number_format($order->total()) . ' تومان';
        $lines[] = $order->paymentMethod()->settlesImmediately()
            ? 'وضعیت تسویه: پرداخت‌شده'
            : 'وضعیت تسویه: هنگام تحویل (پرداخت در محل)';

        return implode(PHP_EOL, $lines);
    }
}
