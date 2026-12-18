<?php

declare(strict_types=1);

/**
 * کلاس «همه‌کاره» — نمونه‌ی نقض SRP:
 * اعتبارسنجی + ذخیره‌سازی + فاکتور + ایمیل + لاگ، همه در یک کلاس.
 * هر تغییری (فرمت فاکتور، SMTP جدید، قواعد اعتبارسنجی) یعنی ویرایش همین فایل.
 */
final class Order
{
    /** @var array<int, array{sku: string, title: string, price: float, qty: int}> */
    private array $items = [];

    public function __construct(private string $customerEmail)
    {
    }

    public function addItem(string $sku, string $title, float $price, int $qty): void
    {
        $this->items[] = ['sku' => $sku, 'title' => $title, 'price' => $price, 'qty' => $qty];
    }

    // مسئولیت ۱: اعتبارسنجی — قواعد کسب‌وکار
    public function validate(): bool
    {
        if (!filter_var($this->customerEmail, FILTER_VALIDATE_EMAIL)) {
            echo "ایمیل مشتری نامعتبر است" . PHP_EOL;
            return false;
        }
        if ($this->items === []) {
            echo "سفارش نمی‌تواند خالی باشد" . PHP_EOL;
            return false;
        }
        foreach ($this->items as $item) {
            if ($item['price'] <= 0 || $item['qty'] <= 0) {
                echo "قیمت یا تعداد آیتم «{$item['title']}» نامعتبر است" . PHP_EOL;
                return false;
            }
        }
        return true;
    }

    // مسئولیت ۲: ذخیره‌سازی — نگرانی زیرساخت
    public function save(): int
    {
        static $lastId = 1000;
        $id = ++$lastId;
        // در پروژه‌ی واقعی: INSERT INTO orders ...
        echo "سفارش #{$id} در دیتابیس ذخیره شد" . PHP_EOL;
        return $id;
    }

    // مسئولیت ۳: تولید فاکتور — نگرانی نمایش/مالی
    public function generateInvoice(int $orderId): string
    {
        $lines = ["فاکتور سفارش #{$orderId}", str_repeat('-', 30)];
        foreach ($this->items as $item) {
            $lines[] = sprintf('%s × %d = %s تومان', $item['title'], $item['qty'], number_format($item['price'] * $item['qty']));
        }
        $lines[] = str_repeat('-', 30);
        $lines[] = 'مبلغ کل: ' . number_format($this->total()) . ' تومان';

        return implode(PHP_EOL, $lines);
    }

    // مسئولیت ۴: ارسال ایمیل — نگرانی ارتباط با سرویس بیرونی
    public function sendConfirmationEmail(int $orderId): bool
    {
        echo "ایمیل «فاکتور سفارش #{$orderId}» به {$this->customerEmail} ارسال شد" . PHP_EOL;
        return true;
    }

    // مسئولیت ۵: لاگ — نگرانی رصد و عیب‌یابی
    public function log(string $message): void
    {
        echo '[Log] ' . $message . PHP_EOL;
    }

    private function total(): float
    {
        $sum = 0.0;
        foreach ($this->items as $item) {
            $sum += $item['price'] * $item['qty'];
        }
        return $sum;
    }
}
