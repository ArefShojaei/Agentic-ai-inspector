<?php

declare(strict_types=1);

namespace Modular\Modules\Orders\Api;

/**
 * رویداد بین‌ماژولی «سفارش ثبت شد» — قرارداد عمومی ماژول Orders.
 * این اولین نقطه‌ی تماس با ماژول‌های دیگر است: رویداد در Api/ زندگی می‌کند
 * چون مصرف‌کننده‌اش (Inventory و بعلاوه هر ماژول تازه) بیرون از مرز ماست.
 */
final class OrderPlaced
{
    /**
     * @param list<array{bookId: int, title: string, qty: int, price: int}> $lines
     */
    public function __construct(
        public readonly string $orderId,
        public readonly string $customer,
        public readonly array $lines,
        public readonly int $total,
        public readonly string $occurredOn,
    ) {
    }
}
