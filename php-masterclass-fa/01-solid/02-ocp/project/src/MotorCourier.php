<?php

declare(strict_types=1);

/**
 * پیک موتوری: فقط داخل شهر (حداکثر ۲۵ کیلومتر) — قاعده‌ی واقعی این سرویس.
 * این «قاعده‌ی دامنه» داخل خودِ روش ارسال زندگی می‌کند، نه داخل یک if مرکزی.
 */
final class MotorCourier implements ShippingMethod
{
    private const MAX_DISTANCE_KM = 25.0;
    private const BASE_COST = 25_000;
    private const PER_KM = 1_500;

    public function name(): string
    {
        return 'پیک موتوری';
    }

    public function etaDays(): int
    {
        return 1;
    }

    public function calculateCost(Shipment $shipment): int
    {
        if ($shipment->distanceKm > self::MAX_DISTANCE_KM) {
            throw new DomainException(
                sprintf('پیک موتوری فقط داخل شهر است؛ %.1f کیلومتر خارج از سرویس است', $shipment->distanceKm),
            );
        }

        return (int) round(self::BASE_COST + self::PER_KM * $shipment->distanceKm);
    }
}
