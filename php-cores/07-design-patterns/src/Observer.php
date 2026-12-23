<?php

declare(strict_types=1);

namespace Cores\Patterns\Behavioral;

/**
 * الگوی Observer + Mediator (Event Dispatcher)
 * — دقیقاً ساختار Illuminate\Events\Dispatcher لاراول:
 *    Event::listen(OrderPlaced::class, [SendInvoice::class, 'handle']);
 *    Event::dispatch(new OrderPlaced(...));
 */
interface Listener
{
    public function handle(object $event): void;
}

/** رخداد دامنه: «سفارش ثبت شد» */
final class OrderPlaced
{
    public function __construct(
        public readonly string $orderId,
        public readonly int $total,
    ) {
    }
}

/** شنوندهٔ ۱: ارسال فاکتور */
final class SendInvoiceListener implements Listener
{
    public function handle(object $event): void
    {
        $order = $event instanceof OrderPlaced ? $event : null;

        printf('    [SendInvoice] فاکتور سفارش %s (مبلغ %d) ایمیل شد%s', $order?->orderId, $order?->total ?? 0, PHP_EOL);
    }
}

/** شنوندهٔ ۲: اطلاع به انبار */
final class NotifyWarehouseListener implements Listener
{
    public function handle(object $event): void
    {
        $orderId = $event instanceof OrderPlaced ? $event->orderId : '?';

        printf('    [Warehouse]  آیتم‌های سفارش %s برای بسته‌بندی چیده شد%s', $orderId, PHP_EOL);
    }
}

/**
 * Dispatcher — رخداد را به همهٔ شنونده‌هایش می‌رساند.
 * نکتهٔ معماری: publisher و subscriber یکدیگر را نمی‌شناسند؛
 * فقط به این کلاس اعتماد می‌کنند (loose coupling).
 */
final class EventDispatcher
{
    /** @var array<string, Listener[]> */
    private array $listeners = [];

    public function listen(string $eventClass, Listener $listener): void
    {
        $this->listeners[$eventClass][] = $listener;
    }

    /** @return int تعداد شنونده‌های فراخوانی‌شده */
    public function dispatch(object $event): int
    {
        $eventClass = $event::class;
        $called     = 0;

        foreach ($this->listeners[$eventClass] ?? [] as $listener) {
            $listener->handle($event);
            $called++;
        }

        return $called;
    }
}
