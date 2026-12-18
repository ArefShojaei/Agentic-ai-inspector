<?php

declare(strict_types=1);

/**
 * قرارداد نوشیدنی — هم پایه و هم همه‌ی تزئین‌گرها این را پیاده می‌کنند
 */
interface Drink
{
    public function cost(): int; // تومان

    public function description(): string;

    /** فهرست لایه‌ها برای فاکتور مشتری */
    public function layers(): array;
}
