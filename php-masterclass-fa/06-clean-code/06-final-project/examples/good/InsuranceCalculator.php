<?php

declare(strict_types=1);

// ✅ بیمه: ۷٪ از «پایه + اضافه‌کاری» با سقف مشخص — سقف‌گذاری با min، نه if سرگردان.
final class InsuranceCalculator
{
    public function __construct(
        private readonly PayrollRules $rules,
    ) {
    }

    public function contribution(float $insuranceBase): float
    {
        return min(
            $insuranceBase * $this->rules->insuranceRate,
            $this->rules->insuranceCeiling
        );
    }
}
