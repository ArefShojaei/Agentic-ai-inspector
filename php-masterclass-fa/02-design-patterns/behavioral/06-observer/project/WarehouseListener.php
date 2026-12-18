<?php

declare(strict_types=1);

/** ناظر: کاهش موجودی انبار بعد از ثبت سفارش */
final class WarehouseListener
{
    /** موجودی فرضی — وضعیت داخل خودِ ناظر نگه داشته می‌شود (در واقعیت: دیتابیس) */
    private array $stock = ['کتاب Clean Code' => 5, 'ماگ قهوه' => 3, 'کابل HDMI' => 0];

    public function handle(OrderPlaced $event): void
    {
        foreach ($event->items as $item) {
            $remaining = $this->stock[$item] ?? null;

            if ($remaining === null) {
                echo "  [انبار] هشدار: کالای «{$item}» در سیستم انبار شناخته نشد!", PHP_EOL;
                continue;
            }

            if ($remaining < 1) {
                echo "  [انبار] هشدار: موجودی «{$item}» صفر است!", PHP_EOL;
                continue;
            }

            $this->stock[$item] = $remaining - 1;
            echo "  [انبار] موجودی «{$item}» کاهش یافت: {$remaining} ← " . $this->stock[$item], PHP_EOL;
        }
    }
}
