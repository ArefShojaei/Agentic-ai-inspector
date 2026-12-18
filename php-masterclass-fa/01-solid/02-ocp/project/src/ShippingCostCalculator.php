<?php

declare(strict_types=1);

/**
 * موتور مقایسه‌ی روش‌های ارسال — «بسته برای تغییر».
 * لیست روش‌ها را از بیرون تزریق می‌کند؛ روش جدید یعنی آیتم جدیدِ آرایه، نه ویرایش این کلاس.
 */
final class ShippingCostCalculator
{
    /** @param array<int, ShippingMethod> $methods */
    public function __construct(private readonly array $methods)
    {
    }

    /** @return array<int, ShippingMethod> روش‌های ثبت‌شده‌ی فعلی */
    public function methods(): array
    {
        return $this->methods;
    }

    /** جدول مقایسه‌ی همه‌ی روش‌ها برای یک مرسوله */
    public function compare(Shipment $shipment): string
    {
        $header = sprintf(
            'مرسوله: %.1f کیلوگرم | %.1f کیلومتر | ارزش: %s تومان',
            $shipment->weightKg,
            $shipment->distanceKm,
            number_format($shipment->declaredValue),
        );

        $rows = [$header, str_repeat('-', 56)];
        $quotes = [];

        foreach ($this->methods as $method) {
            try {
                $cost = $method->calculateCost($shipment);
                $quotes[$method->name()] = $cost;
                $rows[] = sprintf('%-20s %14s تومان   (تحویل %d روزه)', $method->name(), number_format($cost), $method->etaDays());
            } catch (DomainException $e) {
                // قاعده‌ی اختصاصیِ این روش (مثل محدوده‌ی جغرافیایی پیک)
                $rows[] = sprintf('%-20s %s', $method->name(), '✗ ' . $e->getMessage());
            }
        }

        if ($quotes !== []) {
            $cheapest = array_keys($quotes, min($quotes), true)[0];
            $rows[] = str_repeat('-', 56);
            $rows[] = 'ارزان‌ترین گزینه: ' . $cheapest;
        }

        return implode(PHP_EOL, $rows);
    }
}
