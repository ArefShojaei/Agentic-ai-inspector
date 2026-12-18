<?php

declare(strict_types=1);

/**
 * روش ارسال «جدید» که بعد از آب‌شدن سیستم فقط با همین یک فایل اضافه شد.
 * نه ShippingMethod تغییر کرد، نه ShippingCostCalculator، نه روش‌های قبلی.
 */
final class DroneDelivery implements ShippingMethod
{
    private const BASE_COST = 60_000;
    private const PER_KG = 5_000;
    private const PER_KM = 800;

    public function name(): string
    {
        return 'پهپاد (تجربی)';
    }

    public function etaDays(): int
    {
        return 1;
    }

    public function calculateCost(Shipment $shipment): int
    {
        return (int) round(
            self::BASE_COST
            + self::PER_KG * $shipment->weightKg
            + self::PER_KM * $shipment->distanceKm,
        );
    }
}
