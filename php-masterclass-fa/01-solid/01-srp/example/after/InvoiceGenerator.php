<?php

declare(strict_types=1);

/**
 * مسئولیتِ تنها: ساخت متن فاکتور.
 * تغییر قالب فاکتور → فقط این فایل.
 */
final class InvoiceGenerator
{
    public function generate(Order $order, int $orderId): string
    {
        $lines = ["فاکتور سفارش #{$orderId}", str_repeat('-', 30)];
        foreach ($order->items() as $item) {
            $lines[] = sprintf('%s × %d = %s تومان', $item['title'], $item['qty'], number_format($item['price'] * $item['qty']));
        }
        $lines[] = str_repeat('-', 30);
        $lines[] = 'مبلغ کل: ' . number_format($order->total()) . ' تومان';

        return implode(PHP_EOL, $lines);
    }
}
