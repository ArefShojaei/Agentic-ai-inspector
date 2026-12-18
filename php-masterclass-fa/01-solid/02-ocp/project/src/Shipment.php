<?php

declare(strict_types=1);

/**
 * موجودیت مرسوله: وزن، مسافت و ارزش محموله.
 * اعتبار داده‌ها از لحظه‌ی ساخت تضمین می‌شود.
 */
final class Shipment
{
    public function __construct(
        public readonly float $weightKg,
        public readonly float $distanceKm,
        public readonly float $declaredValue = 0.0,
    ) {
        if ($weightKg <= 0.0 || $distanceKm <= 0.0) {
            throw new InvalidArgumentException(
                sprintf('وزن (%.2f کیلوگرم) و مسافت (%.2f کیلومتر) باید مثبت باشند', $weightKg, $distanceKm),
            );
        }
    }
}
