<?php

declare(strict_types=1);

namespace Cqrs\WriteSide;

use Cqrs\Domain\OrderCancelled;
use Cqrs\Domain\OrderPlaced;
use Cqrs\Shared\EventBus;

/**
 * هندلر نوشتنِ «ثبت سفارش» — کل قواعد و اعتبارسنجی این‌جاست.
 * هیچ ایده‌ای درباره‌ی شکل خروجی و تابلو ندارد؛ فقط واقعیت را به‌صورت رویداد ثبت می‌کند.
 */
final class PlaceOrderHandler
{
    private int $sequence = 0;

    public function __construct(
        private readonly EventStore $store,
        private readonly EventBus $bus,
    ) {
    }

    /** کاتالوگ ثابت دمو: شناسه => [عنوان، قیمت] */
    private const CATALOG = [
        1 => ['title' => 'Clean Architecture', 'price' => 620_000],
        2 => ['title' => 'PHP Objects, Patterns, and Practice', 'price' => 480_000],
        3 => ['title' => 'Domain-Driven Design', 'price' => 750_000],
    ];

    /** @param PlaceOrderCommand $command */
    public function handle(PlaceOrderCommand $command): string
    {
        // اعتبارسنجیِ سمت نوشتن — سمت خواندن هرگز این بار را نمی‌کشد
        if (trim($command->customer) === '') {
            throw new \InvalidArgumentException('نام مشتری نمی‌تواند خالی باشد.');
        }
        if ($command->quantities === []) {
            throw new \InvalidArgumentException('سبد خرید خالی است.');
        }

        $lines = [];
        $total = 0;
        foreach ($command->quantities as $bookId => $qty) {
            $book = self::CATALOG[$bookId] ?? null;
            if ($book === null) {
                throw new \InvalidArgumentException("کتاب شماره {$bookId} در کاتالوگ نیست.");
            }
            if ($qty < 1) {
                throw new \InvalidArgumentException('تعداد هر کتاب باید حداقل ۱ باشد.');
            }
            $lines[] = ['title' => $book['title'], 'qty' => $qty, 'price' => $book['price']];
            $total += $book['price'] * $qty;
        }

        // ثبت واقعیت + انتشار روی باس
        $this->sequence++;
        $event = new OrderPlaced(
            orderId: sprintf('ORD-CQR-%03d', $this->sequence),
            customer: $command->customer,
            lines: $lines,
            total: $total,
            occurredOn: date('Y-m-d H:i:s'),
        );
        $this->store->append($event);
        $this->bus->dispatch($event);

        return $event->orderId;
    }
}
