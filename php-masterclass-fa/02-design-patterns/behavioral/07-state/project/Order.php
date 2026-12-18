<?php

declare(strict_types=1);

/**
 * سفارش (Context): صاحب وضعیت.
 * متدهای کسب‌وکارش فقط از مسیرهای مجازِ OrderStatus رد می‌شوند.
 */
final class Order
{
    public function __construct(
        public readonly int $id,
        public readonly string $customer,
        public readonly int $amount,
        private OrderStatus $status = OrderStatus::Pending,
    ) {
    }

    public function status(): OrderStatus
    {
        return $this->status;
    }

    public function pay(): void
    {
        $this->transitionTo(OrderStatus::Paid);
    }

    public function ship(): void
    {
        $this->transitionTo(OrderStatus::Shipped);
    }

    public function deliver(): void
    {
        $this->transitionTo(OrderStatus::Delivered);
    }

    public function cancel(): void
    {
        $this->transitionTo(OrderStatus::Cancelled);
    }

    /** بازگشت وجه — فقط در وضعیت‌هایی که پولِ قابل‌بازگشت دارند */
    public function refund(): int
    {
        if (!$this->status->cancellable()) {
            throw new InvalidTransitionException(sprintf(
                'در وضعیت «%s» امکان لغو و بازگشت وجه وجود ندارد.',
                $this->status->label(),
            ));
        }

        $amount = $this->status->refundableAmount($this->amount);
        $this->cancel();

        return $amount;
    }

    /** گارد متمرکز: تمام تغییر وضعیت از اینجا می‌گذرد */
    private function transitionTo(OrderStatus $target): void
    {
        if (!$this->status->canTransitionTo($target)) {
            throw InvalidTransitionException::unsupported($this->status, $target);
        }

        $this->status = $target;
    }
}
