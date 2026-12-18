<?php

declare(strict_types=1);

/**
 * Virtual Proxy — نوع سوم Lazy Load.
 * «ظاهرِ» مشتری است اما خودِ او نیست؛ با اولین فراخوانی متد، مشتری واقعی را
 * از دیتابیس می‌سازد و از آن به بعد فقط پاسخ‌گوی همان است.
 */
final class CustomerProxy implements CustomerView
{
    private ?Customer $real = null;

    public function __construct(
        private readonly int $customerId,
        private readonly CustomerMapper $mapper,
    ) {
    }

    public function name(): string
    {
        return $this->loadReal()->name();
    }

    public function email(): string
    {
        return $this->loadReal()->email();
    }

    /** بارگذاری مشتری واقعی فقط در اولین دسترسی */
    private function loadReal(): Customer
    {
        return $this->real ??= $this->mapper->findById($this->customerId)
            ?? throw new RuntimeException("مشتری {$this->customerId} پیدا نشد.");
    }
}
