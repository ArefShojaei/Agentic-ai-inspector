<?php

declare(strict_types=1);

/**
 * موجودیت حساب بانکی — خالص و بدون دانش ذخیره‌سازی.
 * قانون دامنه: حساب نمی‌تواند منفی شود.
 */
final class Account
{
    private ?int $id;

    public function __construct(
        private readonly string $owner,
        private float $balance,
        ?int $id = null,
    ) {
        $this->id = $id;
    }

    /** ساخت حساب جدید (هنوز ذخیره نشده) */
    public static function open(string $owner, float $initialBalance): self
    {
        return new self($owner, $initialBalance);
    }

    /** بازسازی حساب موجود از دیتابیس */
    public static function reconstitute(int $id, string $owner, float $balance): self
    {
        return new self($owner, $balance, $id);
    }

    /** برداشت — قانون دامنه: موجودی کافی لازم است */
    public function withdraw(float $amount): void
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('مبلغ برداشت باید مثبت باشد.');
        }
        if ($this->balance < $amount) {
            $formatted = number_format($this->balance, 0, '.', ',');
            throw new DomainException("موجودی {$this->owner} کافی نیست (موجودی: {$formatted})");
        }
        $this->balance -= $amount;
    }

    /** واریز */
    public function deposit(float $amount): void
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('مبلغ واریز باید مثبت باشد.');
        }
        $this->balance += $amount;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function owner(): string
    {
        return $this->owner;
    }

    public function balance(): float
    {
        return $this->balance;
    }

    public function assignId(int $id): void
    {
        $this->id ??= $id;
    }
}
