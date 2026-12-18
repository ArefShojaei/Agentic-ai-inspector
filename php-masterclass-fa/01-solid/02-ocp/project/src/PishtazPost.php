<?php

declare(strict_types=1);

/**
 * پست پیشتاز: پایه + به‌ازای هر کیلوگرم + به‌ازای هر کیلومتر.
 */
final class PishtazPost implements ShippingMethod
{
    private const BASE_COST = 30_000;
    private const PER_KG = 2_000;
    private const PER_KM = 350;

    public function name(): string
    {
        return 'پست پیشتاز';
    }

    public function etaDays(): int
    {
        return 3;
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
