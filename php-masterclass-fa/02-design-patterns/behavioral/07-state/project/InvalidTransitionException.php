<?php

declare(strict_types=1);

/** خطای انتقال غیرمجاز وضعیت — با پیام فارسی خوانا */
final class InvalidTransitionException extends RuntimeException
{
    public static function unsupported(OrderStatus $from, OrderStatus $to): self
    {
        $allowed = $from->allowedTransitions();

        return new self(sprintf(
            $allowed === []
                ? 'انتقال غیرمجاز: سفارش «%s» وضعیت پایانی است و دیگر تغییر نمی‌کند (تلاش برای «%s»).'
                : 'انتقال غیرمجاز: سفارش «%s» نمی‌تواند به «%s» برود. (مجاز: %s)',
            ...($allowed === []
                ? [$from->label(), $to->label()]
                : [
                    $from->label(),
                    $to->label(),
                    implode('، ', array_map(static fn (OrderStatus $s) => $s->label(), $allowed)),
                ]),
        ));
    }
}
