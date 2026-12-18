<?php

declare(strict_types=1);

/**
 * ارسال بین‌المللی: هزینه‌ی پایه + نرخ سنگین وزنی + درصد گمرک از ارزش محموله.
 */
final class InternationalShipping implements ShippingMethod
{
    private const BASE_COST = 350_000;
    private const PER_KG = 45_000;
    private const CUSTOMS_RATE = 0.09;

    public function name(): string
    {
        return 'ارسال بین‌المللی';
    }

    public function etaDays(): int
    {
        return 12;
    }

    public function calculateCost(Shipment $shipment): int
    {
        return (int) round(
            self::BASE_COST
            + self::PER_KG * $shipment->weightKg
            + self::CUSTOMS_RATE * $shipment->declaredValue,
        );
    }
}
