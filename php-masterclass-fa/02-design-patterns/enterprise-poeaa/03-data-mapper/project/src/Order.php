<?php

declare(strict_types=1);

/**
 * موجودیت دامنه‌ی سفارش — کاملاً خالص (Pure).
 * هیچ چیزی درباره‌ی جدول، ستون، SQL یا ذخیره‌سازی نمی‌داند.
 * می‌توانستید این کلاس را بدون هیچ دیتابیسی تست کنید.
 */
final class Order
{
    public const STATUS_NEW = 'new';
    public const STATUS_PAID = 'paid';
    public const STATUS_SHIPPED = 'shipped';

    private ?int $id;

    /** @var array<int, array{name: string, qty: int, price: float}> اقلام سفارش */
    private array $items = [];

    private function __construct(
        ?int $id,
        private string $customer,
        private string $status = self::STATUS_NEW,
    ) {
        $this->id = $id;
    }

    /** شناسه‌ی دیتابیسی (null یعنی هنوز ذخیره نشده) */
    public function id(): ?int
    {
        return $this->id;
    }

    /** متد کارخانه برای ساخت سفارش جدید (هنوز ذخیره نشده) */
    public static function place(string $customer): self
    {
        return new self(null, $customer);
    }

    /** بازسازی سفارشِ موجود — فقط Mapper از داخل کلاس این متد را صدا می‌زند */
    public static function reconstitute(?int $id, string $customer, string $status): self
    {
        return new self($id, $customer, $status);
    }

    /**
     * اختصاص شناسه‌ی دیتابیس — فقط Mapper بعد از درج صدا می‌زند.
     * به دامنه‌ی دیگر اجازه ندهید این متد را صدا بزند.
     */
    public function assignId(int $id): void
    {
        $this->id ??= $id; // فقط یک‌بار؛ درخواست دوم نادیده گرفته می‌شود
    }

    /** افزودن قلم به سفارش — قانون دامنه: تعداد باید مثبت باشد */
    public function addItem(string $name, int $qty, float $price): void
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException('تعداد قلم باید مثبت باشد.');
        }
        $this->items[] = ['name' => $name, 'qty' => $qty, 'price' => $price];
    }

    /** مجموع مبلغ سفارش — منطق دامنه خالص، بدون هیچ کوئری */
    public function total(): float
    {
        return array_sum(array_map(
            static fn (array $i): float => $i['qty'] * $i['price'],
            $this->items
        ));
    }

    /** پرداخت سفارش — قانون دامنه: سفارش خالی قابل پرداخت نیست */
    public function markPaid(): void
    {
        if ($this->items === []) {
            throw new DomainException('سفارش بدون قلم قابل پرداخت نیست.');
        }
        $this->status = self::STATUS_PAID;
    }

    public function customer(): string
    {
        return $this->customer;
    }

    public function status(): string
    {
        return $this->status;
    }

    /** @return array<int, array{name: string, qty: int, price: float}> */
    public function items(): array
    {
        return $this->items;
    }
}
