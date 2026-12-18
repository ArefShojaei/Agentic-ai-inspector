<?php

declare(strict_types=1);

/**
 * قرارداد «روش ارسال» — کل اصل OCP به همین قرارداد وصل است.
 * روش ارسالِ جدید = پیاده‌سازیِ جدیدِ همین اینترفیس؛ بدون ویرایش هیچ کلاس دیگری.
 */
interface ShippingMethod
{
    public function name(): string;

    /** زمان تحویل تقریبی به روز */
    public function etaDays(): int;

    /** هزینه‌ی ارسال به تومان (اعداد صحیح) */
    public function calculateCost(Shipment $shipment): int;
}
