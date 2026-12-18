<?php

declare(strict_types=1);

namespace Cqrs\ReadSide;

/**
 * ردیف تابلو — مدل خواندنی: مسطح، بدون منطق، آماده‌ی نمایش.
 */
final class OrderRow
{
    public string $status = 'فعال';

    public string $cancelledReason = '';

    /**
     * @param list<array{title: string, qty: int, price: int}> $lines
     */
    public function __construct(
        public readonly string $orderId,
        public readonly string $customer,
        public readonly array $lines,
        public readonly int $total,
    ) {
    }

    public function cancel(string $reason): void
    {
        $this->status = 'لغوشده';
        $this->cancelledReason = $reason;
    }

    public function itemsSummary(): string
    {
        $parts = array_map(
            static fn (array $line): string => "{$line['title']} ×{$line['qty']}",
            $this->lines,
        );

        return implode(' + ', $parts);
    }

    public function formattedTotal(): string
    {
        return number_format($this->total) . ' تومان';
    }
}
