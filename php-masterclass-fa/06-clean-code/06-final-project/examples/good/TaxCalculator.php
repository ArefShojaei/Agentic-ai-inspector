<?php

declare(strict_types=1);

// ✅ مالیات پله‌ای: تا آستانه‌ی اول معاف، مازاد اول ۱۰٪، مازاد دوم ۱۵٪.
// پله‌ها و نرخ‌ها از PayrollRules می‌آیند، نه از حفظ.
final class TaxCalculator
{
    public function __construct(
        private readonly PayrollRules $rules,
    ) {
    }

    public function taxOn(float $taxableAmount): float
    {
        $tax = 0.0;
        if ($taxableAmount > $this->rules->taxFirstThreshold) {
            $tax = ($taxableAmount - $this->rules->taxFirstThreshold) * $this->rules->taxFirstRate;
        }
        if ($taxableAmount > $this->rules->taxSecondThreshold) {
            $tax += ($taxableAmount - $this->rules->taxSecondThreshold) * $this->rules->taxSecondRate;
        }
        return $tax;
    }
}
