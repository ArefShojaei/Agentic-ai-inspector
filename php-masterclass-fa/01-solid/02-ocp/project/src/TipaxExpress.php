<?php

declare(strict_types=1);

/**
 * تیپاکس (پیک موتوری برون‌شهری): پایه بالاتر اما نرخ کیلومتریِ ارزان‌تر.
 */
final class TipaxExpress implements ShippingMethod
{
    private const BASE_COST = 45_000;
    private const PER_KG = 1_500;
    private const PER_KM = 250;

    public function name(): string
    {
        return 'تیپاکس';
    }

    public function etaDays(): int
    {
        return 2;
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
